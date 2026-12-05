<?php

namespace Tests\Feature;

use App\Jobs\SendJobNotificationJob;
use App\Models\Category;
use App\Models\Job;
use App\Models\User;
use App\Notifications\DigestJobMatchNotification;
use App\Notifications\NewJobMatchNotification;
use App\Notifications\SavedJobDeadlineReminderNotification;
use App\Services\AlertDispatcherService;
use App\Services\JobMatcherService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApiPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_endpoint_returns_seeded_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonCount(38)
            ->assertJsonFragment(['slug' => 'computer-science'])
            ->assertJsonFragment(['slug' => 'mechanical-engineering'])
            ->assertJsonFragment(['slug' => 'human-resources']);
    }

    public function test_jobs_listing_filters_and_show_increment_view_count(): void
    {
        $this->seed(CategorySeeder::class);
        $csCategory = Category::where('slug', 'computer-science')->firstOrFail();

        $activeJob = Job::create([
            'external_id' => 'rw-1',
            'source' => 'reliefweb',
            'source_url' => 'https://reliefweb.int/job/1',
            'title' => 'Junior Software Engineer',
            'organization_name' => 'UNDP Ethiopia',
            'category_id' => $csCategory->id,
            'location' => 'Addis Ababa, Ethiopia',
            'sector' => 'UN',
            'experience_required' => 'Fresh Graduate',
            'qualification_required' => "Bachelor's Degree",
            'deadline' => now()->addDays(10)->toDateString(),
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        Job::create([
            'external_id' => 'rw-expired',
            'source' => 'reliefweb',
            'source_url' => 'https://reliefweb.int/job/2',
            'title' => 'Expired Role',
            'organization_name' => 'Old Org',
            'deadline' => now()->subDays(2)->toDateString(),
            'posted_at' => now()->subDays(10)->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/jobs?fresh_graduate=true&sector=UN&search=Software&per_page=200&sort_by=deadline&sort_dir=asc');

        $response->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('per_page', 200)
            ->assertJsonPath('data.0.id', $activeJob->id);

        $detail = $this->getJson("/api/jobs/{$activeJob->id}");
        $detail->assertOk()->assertJsonPath('view_count', 1);
    }

    public function test_auth_profile_saved_jobs_and_notifications_require_sanctum(): void
    {
        Notification::fake();
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/saved-jobs')->assertStatus(401);

        $register = $this->postJson('/api/register', [
            'name' => 'Dawit Tadesse',
            'email' => 'dawit@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'department' => 'Computer Science & IT',
        ]);

        $register->assertStatus(201)->assertJsonStructure(['user', 'token']);
        $token = $register->json('token');

        $job = Job::create([
            'source' => 'reliefweb',
            'source_url' => 'https://reliefweb.int/job/99',
            'title' => 'Full Stack Developer',
            'organization_name' => 'Tech Ethiopia',
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->withToken($token)
            ->postJson("/api/saved-jobs/{$job->id}")
            ->assertStatus(201);

        $this->withToken($token)
            ->getJson('/api/saved-jobs')
            ->assertOk()
            ->assertJsonCount(1);

        $this->withToken($token)
            ->deleteJson("/api/saved-jobs/{$job->id}")
            ->assertOk();

        $this->withToken($token)
            ->putJson('/api/user', [
                'name' => 'Dawit Updated',
                'email' => 'dawit.new@example.com',
                'current_password' => 'password123',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
                'telegram_chat_id' => '987654321',
                'notify_telegram' => true,
                'departments' => ['Computer Science & IT', 'Economics', 'Cybersecurity'],
                'alert_frequency' => 'daily',
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Dawit Updated')
            ->assertJsonPath('email', 'dawit.new@example.com')
            ->assertJsonPath('telegram_chat_id', '987654321')
            ->assertJsonPath('department', 'Computer Science & IT')
            ->assertJsonPath('alert_frequency', 'daily')
            ->assertJsonCount(3, 'departments');

        $this->withToken($token)
            ->getJson('/api/notifications/status')
            ->assertOk()
            ->assertJsonStructure(['telegram_configured', 'telegram_bot_username', 'mail_configured']);

        Mail::fake();
        config(['mail.default' => 'array']);

        $this->withToken($token)
            ->postJson('/api/notifications/test')
            ->assertOk()
            ->assertJsonStructure(['email', 'telegram', 'messages']);

        config(['services.telegram.bot_token' => 'fake-bot-token']);
        Http::fake([
            'api.telegram.org/botfake-bot-token/getUpdates*' => Http::response([
                'ok' => true,
                'result' => [
                    [
                        'message' => [
                            'from' => ['id' => 55443322, 'username' => 'melaku_test'],
                            'chat' => ['id' => 55443322, 'username' => 'melaku_test'],
                        ],
                    ],
                ],
            ], 200),
            'api.telegram.org/botfake-bot-token/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $this->withToken($token)
            ->postJson('/api/notifications/test', [
                'notify_email' => false,
                'notify_telegram' => true,
                'telegram_chat_id' => 'melaku_test',
            ])
            ->assertOk()
            ->assertJsonPath('telegram', 'sent')
            ->assertJsonPath('resolved_chat_id', '55443322');

        $this->withToken($token)
            ->postJson('/api/notifications/send-matching')
            ->assertOk()
            ->assertJsonStructure(['matched', 'sent_channels', 'message']);
    }

    public function test_jobs_endpoint_filters_by_multiple_categories_and_notifies_multi_department_users(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $cs = Category::where('slug', 'computer-science')->firstOrFail();
        $econ = Category::where('slug', 'economics')->firstOrFail();
        $law = Category::where('slug', 'law')->firstOrFail();

        $csJob = Job::create([
            'source' => 'ethiojobs',
            'source_url' => 'https://ethiojobs.net/job/cs-1',
            'title' => 'IT Officer',
            'organization_name' => 'Tech Org',
            'category_id' => $cs->id,
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        Job::create([
            'source' => 'ethiojobs',
            'source_url' => 'https://ethiojobs.net/job/econ-1',
            'title' => 'Macroeconomic Analyst',
            'organization_name' => 'Econ Org',
            'category_id' => $econ->id,
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        Job::create([
            'source' => 'ethiojobs',
            'source_url' => 'https://ethiojobs.net/job/law-1',
            'title' => 'Legal Advisor',
            'organization_name' => 'Law Org',
            'category_id' => $law->id,
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->getJson("/api/jobs?categories={$cs->id},{$econ->id}")
            ->assertOk()
            ->assertJsonPath('total', 2);

        $multiUser = User::factory()->create([
            'department' => 'Computer Science & IT',
            'departments' => ['Computer Science & IT', 'Economics'],
            'notify_email' => true,
            'alert_frequency' => 'instant',
        ]);

        (new SendJobNotificationJob($csJob->id))->handle();

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $multiUser->id,
            'job_id' => $csJob->id,
            'channel' => 'email',
        ]);
    }

    public function test_daily_digest_sends_batched_email_and_telegram_to_multiple_users(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();
        Notification::fake();

        $cs = Category::where('slug', 'computer-science')->firstOrFail();

        $job1 = Job::create([
            'source' => 'ethiojobs',
            'source_url' => 'https://ethiojobs.net/job/digest-1',
            'title' => 'Cloud Security Engineer',
            'organization_name' => 'Ethio Cloud',
            'category_id' => $cs->id,
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $job2 = Job::create([
            'source' => 'geezjobs',
            'source_url' => 'https://geezjobs.com/job/digest-2',
            'title' => 'IT Support Analyst',
            'organization_name' => 'Addis Bank',
            'category_id' => $cs->id,
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $userA = User::factory()->create([
            'department' => 'Computer Science & IT',
            'departments' => ['Computer Science & IT'],
            'notify_email' => true,
            'notify_telegram' => true,
            'telegram_chat_id' => '111222333',
            'alert_frequency' => 'daily',
        ]);

        $userB = User::factory()->create([
            'department' => 'Cloud Security',
            'departments' => ['Cloud Security'],
            'notify_email' => true,
            'notify_telegram' => false,
            'alert_frequency' => 'daily',
        ]);

        config(['services.telegram.bot_token' => 'fake-bot-token']);
        Http::fake([
            'api.telegram.org/botfake-bot-token/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $this->artisan('jobs:send-digest')->assertExitCode(0);

        Notification::assertSentTo($userA, DigestJobMatchNotification::class);
        Notification::assertSentTo($userB, NewJobMatchNotification::class);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $userA->id,
            'job_id' => $job1->id,
            'channel' => 'telegram',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $userA->id,
            'job_id' => $job2->id,
            'channel' => 'email',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $userB->id,
            'job_id' => $job1->id,
            'channel' => 'email',
        ]);
    }

    public function test_job_matcher_respects_qualification_experience_and_location_and_batches_instant_alerts(): void
    {
        $this->seed(CategorySeeder::class);
        Notification::fake();

        $cs = Category::where('slug', 'computer-science')->firstOrFail();

        $entryAddisJob = Job::create([
            'source' => 'ethiojobs',
            'source_url' => 'https://ethiojobs.net/job/m-1',
            'title' => 'Junior IT Assistant',
            'organization_name' => 'Addis Tech',
            'category_id' => $cs->id,
            'location' => 'Addis Ababa, Ethiopia',
            'qualification_required' => "Bachelor's Degree",
            'experience_required' => 'Fresh Graduate',
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $seniorAddisJob = Job::create([
            'source' => 'ethiojobs',
            'source_url' => 'https://ethiojobs.net/job/m-2',
            'title' => 'Principal Systems Architect',
            'organization_name' => 'Addis Tech',
            'category_id' => $cs->id,
            'location' => 'Addis Ababa, Ethiopia',
            'qualification_required' => 'PhD',
            'experience_required' => '5+ years',
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $freshGradUser = User::factory()->create([
            'department' => 'Computer Science & IT',
            'departments' => ['Computer Science & IT'],
            'qualification' => "Bachelor's Degree",
            'experience_level' => 'Fresh Graduate',
            'preferred_location' => 'Addis Ababa',
            'notify_email' => true,
            'notify_telegram' => false,
            'alert_frequency' => 'instant',
        ]);

        $this->assertTrue(JobMatcherService::matchesUser($entryAddisJob, $freshGradUser));
        $this->assertFalse(JobMatcherService::matchesUser($seniorAddisJob, $freshGradUser));

        $sent = app(AlertDispatcherService::class)->dispatchForJobs(
            collect([$entryAddisJob, $seniorAddisJob]),
            'instant'
        );

        $this->assertSame(1, $sent);
        Notification::assertSentTo($freshGradUser, NewJobMatchNotification::class);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $freshGradUser->id,
            'job_id' => $entryAddisJob->id,
            'channel' => 'email',
        ]);
        $this->assertDatabaseMissing('notification_logs', [
            'user_id' => $freshGradUser->id,
            'job_id' => $seniorAddisJob->id,
        ]);
    }

    public function test_guest_subscription_endpoint(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::firstOrFail();

        $response = $this->postJson('/api/subscribe', [
            'email' => 'guest@example.com',
            'category_id' => $category->id,
            'qualification' => "Bachelor's Degree",
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('subscription.email', 'guest@example.com');
    }

    public function test_reliefweb_scraper_command_saves_jobs_and_avoids_duplicates(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        Http::fake([
            'api.reliefweb.int/*' => Http::response([
                'totalCount' => 1,
                'data' => [
                    [
                        'id' => '4001234',
                        'fields' => [
                            'title' => 'Software & Data Systems Officer',
                            'body' => 'Bachelor degree required, 0-2 years experience.',
                            'source' => [['name' => 'UNICEF Ethiopia']],
                            'city' => [['name' => 'Addis Ababa']],
                            'url' => 'https://reliefweb.int/job/4001234',
                            'date' => [
                                'created' => now()->toIso8601String(),
                                'closing' => now()->addDays(14)->toIso8601String(),
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('scrape:reliefweb')
            ->expectsOutputToContain('Saved 1 new jobs.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('jobs', [
            'source' => 'reliefweb',
            'external_id' => '4001234',
            'organization_name' => 'UNICEF Ethiopia',
        ]);

        // Second run should detect duplicate and save 0
        $this->artisan('scrape:reliefweb')
            ->expectsOutputToContain('Done. Saved 0 new jobs.')
            ->assertExitCode(0);
    }

    public function test_reliefweb_scraper_falls_back_to_rss_when_api_returns_403(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0">
  <channel>
    <title>ReliefWeb - Ethiopia Jobs</title>
    <item>
      <title>Ethiopia TREE - Agroforestry Training Senior Officer</title>
      <link>https://reliefweb.int/job/4240825/ethiopia-tree-agroforestry</link>
      <pubDate>Wed, 02 Dec 2026 00:10:51 +0000</pubDate>
      <author>One Acre Fund</author>
      <category>Agriculture</category>
      <description><![CDATA[<div class="tag source">Organization: One Acre Fund</div><div class="date closing">Closing date: 15 Feb 2027</div><p>Based in Bahir Dar, Ethiopia. At least 2 years of experience.</p>]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'api.reliefweb.int/*' => Http::response(['status' => 403], 403),
            'reliefweb.int/jobs/rss.xml*' => Http::response($rssXml, 200),
        ]);

        $this->artisan('scrape:reliefweb')
            ->expectsOutputToContain('Done. Saved 1 new jobs.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('jobs', [
            'source' => 'reliefweb',
            'external_id' => '4240825',
            'organization_name' => 'One Acre Fund',
            'location' => 'Bahir Dar, Ethiopia',
            'deadline' => '2027-02-15',
        ]);
    }

    public function test_clean_expired_jobs_command_deactivates_jobs_expired_over_7_days(): void
    {
        $expired = Job::create([
            'source' => 'reliefweb',
            'source_url' => 'https://reliefweb.int/job/old',
            'title' => 'Expired Job',
            'organization_name' => 'Org',
            'deadline' => now()->subDays(8)->toDateString(),
            'is_active' => true,
        ]);

        $this->artisan('jobs:clean-expired')->assertExitCode(0);

        $this->assertFalse($expired->fresh()->is_active);
    }

    public function test_scrape_all_runs_all_three_sources(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"><channel><item>
  <title>Public Health Officer</title>
  <link>https://reliefweb.int/job/500001/public-health</link>
  <pubDate>Wed, 02 Dec 2026 00:10:51 +0000</pubDate>
  <description><![CDATA[<div class="tag source">Organization: WHO Ethiopia</div>]]></description>
</item></channel></rss>
XML;

        $unHtml = '<div id="1" class="job"><a class="jtitle" href="https://unjobs.org/vacancies/12345">ICT Specialist, Addis Ababa</a><br>UNICEF Ethiopia<br>Updated: <time datetime="2026-12-02T12:00:00Z">today</time></div>';

        $ethioNext = json_encode([
            'props' => [
                'pageProps' => [
                    'jobs' => [
                        'data' => [
                            [
                                'title' => 'Senior Accountant',
                                'slug' => 'abc-senior-accountant',
                                'state' => 'Addis Ababa',
                                'description' => '<p>CPA and audit experience.</p>',
                                'date_published' => '2026-12-02T10:00:00Z',
                                'date_expiry' => '2026-12-20T23:59:59Z',
                                'company' => ['name' => 'Ethio Bank'],
                                'catalogs' => [['name' => 'Accounting & Finance']],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        $ethioHtml = '<html><body><script id="__NEXT_DATA__" type="application/json">'.$ethioNext.'</script></body></html>';

        Http::fake([
            'api.reliefweb.int/*' => Http::response(['status' => 403], 403),
            'reliefweb.int/jobs/rss.xml*' => Http::response($rssXml, 200),
            'unjobs.org/*' => Http::response($unHtml, 200),
            'www.ethiojobs.net/*' => Http::sequence()
                ->push($ethioHtml, 200)
                ->push('<html></html>', 200),
        ]);

        $this->artisan('scrape:all')
            ->expectsOutputToContain('Total new jobs saved: 3')
            ->assertExitCode(0);

        $this->assertDatabaseCount('jobs', 3);
    }

    public function test_for_you_endpoint_requires_auth_and_returns_profile_matched_jobs(): void
    {
        $this->seed(CategorySeeder::class);
        $itCategory = Category::where('slug', 'computer-science')->firstOrFail();
        $econCategory = Category::where('slug', 'economics')->firstOrFail();

        $this->getJson('/api/jobs/for-you')->assertUnauthorized();

        $user = User::factory()->create([
            'department' => 'Computer Science & IT',
            'departments' => ['Computer Science & IT'],
            'qualification' => "Bachelor's Degree",
            'experience_level' => '0–2 years',
        ]);

        $matchingJob = Job::create([
            'category_id' => $itCategory->id,
            'title' => 'Junior Laravel Developer',
            'organization_name' => 'Ethio Tech',
            'location' => 'Addis Ababa',
            'description' => 'Entry level PHP role.',
            'qualification' => "Bachelor's Degree",
            'experience_level' => '0–2 years',
            'source_url' => 'https://example.com/jobs/for-you-1',
            'source' => 'ethiojobs',
            'is_active' => true,
            'posted_at' => now()->toDateString(),
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        Job::create([
            'category_id' => $econCategory->id,
            'title' => 'Senior Economist',
            'organization_name' => 'Econ Corp',
            'location' => 'Addis Ababa',
            'description' => 'Senior economics role.',
            'qualification' => "Master's Degree",
            'experience_level' => '5+ years',
            'source_url' => 'https://example.com/jobs/for-you-2',
            'source' => 'ethiojobs',
            'is_active' => true,
            'posted_at' => now()->toDateString(),
            'deadline' => now()->addDays(10)->toDateString(),
        ]);

        $response = $this->actingAs($user)->getJson('/api/jobs/for-you');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingJob->id);
    }

    public function test_saved_job_applied_toggle_and_deadline_reminder_command(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::where('slug', 'computer-science')->firstOrFail();
        Notification::fake();
        config(['services.telegram.bot_token' => 'fake-bot-token']);
        Http::fake([
            'api.telegram.org/botfake-bot-token/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
        ]);

        $user = User::factory()->create([
            'department' => 'Computer Science & IT',
            'departments' => ['Computer Science & IT'],
            'notify_email' => true,
            'notify_telegram' => true,
            'telegram_chat_id' => '123456789',
        ]);

        $urgentUnappliedJob = Job::create([
            'category_id' => $category->id,
            'title' => 'Urgent Software Engineer',
            'organization_name' => 'Addis Labs',
            'location' => 'Addis Ababa',
            'description' => 'Closing soon.',
            'source_url' => 'https://example.com/jobs/urgent-1',
            'source' => 'ethiojobs',
            'is_active' => true,
            'posted_at' => now()->subDays(3)->toDateString(),
            'deadline' => now()->addDay()->toDateString(),
        ]);

        $urgentAppliedJob = Job::create([
            'category_id' => $category->id,
            'title' => 'Already Applied Engineer',
            'organization_name' => 'Addis Labs',
            'location' => 'Addis Ababa',
            'description' => 'Already applied.',
            'source_url' => 'https://example.com/jobs/applied-1',
            'source' => 'ethiojobs',
            'is_active' => true,
            'posted_at' => now()->subDays(3)->toDateString(),
            'deadline' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($user)->postJson("/api/saved-jobs/{$urgentUnappliedJob->id}")->assertCreated();
        $this->actingAs($user)->postJson("/api/saved-jobs/{$urgentAppliedJob->id}")->assertCreated();

        $this->actingAs($user)
            ->postJson("/api/saved-jobs/{$urgentAppliedJob->id}/applied")
            ->assertOk()
            ->assertJsonPath('message', 'Marked as applied.');

        $this->artisan('jobs:remind-saved')
            ->expectsOutputToContain('Sent 1 saved-job deadline reminders.')
            ->assertExitCode(0);

        Notification::assertSentTo(
            $user,
            SavedJobDeadlineReminderNotification::class
        );
        Notification::assertCount(1);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'job_id' => $urgentUnappliedJob->id,
            'channel' => 'email',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'job_id' => $urgentUnappliedJob->id,
            'channel' => 'telegram',
        ]);
        $this->assertDatabaseMissing('notification_logs', [
            'user_id' => $user->id,
            'job_id' => $urgentAppliedJob->id,
        ]);

        // Second run must not re-send already reminded jobs
        $this->artisan('jobs:remind-saved')
            ->expectsOutputToContain('Sent 0 saved-job deadline reminders.')
            ->assertExitCode(0);
    }

    public function test_profile_save_resolves_telegram_warns_when_unresolved_and_dispatches_initial_matches(): void
    {
        $this->seed(CategorySeeder::class);
        Notification::fake();
        config(['services.telegram.bot_token' => 'fake-bot-token']);

        $itCategory = Category::where('slug', 'computer-science')->firstOrFail();

        $matchingJob = Job::create([
            'category_id' => $itCategory->id,
            'title' => 'Backend Systems Engineer',
            'organization_name' => 'Addis Cloud',
            'location' => 'Addis Ababa',
            'description' => 'Laravel and PHP systems role.',
            'source_url' => 'https://example.com/jobs/onboarding-1',
            'source' => 'ethiojobs',
            'is_active' => true,
            'posted_at' => now()->toDateString(),
            'deadline' => now()->addDays(7)->toDateString(),
        ]);

        Http::fake([
            'api.telegram.org/botfake-bot-token/getUpdates*' => Http::response([
                'ok' => true,
                'result' => [
                    [
                        'message' => [
                            'from' => ['id' => 77889900, 'username' => 'friend_tg'],
                            'chat' => ['id' => 77889900, 'username' => 'friend_tg'],
                        ],
                    ],
                ],
            ], 200),
            'api.telegram.org/botfake-bot-token/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $register = $this->postJson('/api/register', [
            'name' => 'Friend Tester',
            'email' => 'friend@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'departments' => ['Computer Science & IT'],
        ]);

        $register->assertCreated()
            ->assertJsonPath('user.notify_email', true)
            ->assertJsonPath('user.notify_telegram', false)
            ->assertJsonPath('user.alert_frequency', 'instant');

        $token = $register->json('token');

        $unresolved = $this->withToken($token)->putJson('/api/user', [
            'telegram_chat_id' => '@not_started_yet',
            'notify_telegram' => true,
            'departments' => ['Computer Science & IT'],
        ]);

        $unresolved->assertOk();
        $this->assertNotEmpty($unresolved->json('telegram_warning'));

        $resolved = $this->withToken($token)->putJson('/api/user', [
            'telegram_chat_id' => '@friend_tg',
            'notify_telegram' => true,
            'notify_email' => true,
            'departments' => ['Computer Science & IT'],
        ]);

        $resolved->assertOk()
            ->assertJsonPath('telegram_chat_id', '77889900')
            ->assertJsonMissingPath('telegram_warning');

        $user = User::where('email', 'friend@example.com')->firstOrFail();

        Notification::assertSentTo($user, NewJobMatchNotification::class);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'job_id' => $matchingJob->id,
            'channel' => 'email',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'job_id' => $matchingJob->id,
            'channel' => 'telegram',
        ]);
    }

    public function test_cron_endpoints_require_bearer_secret_and_execute_tasks(): void
    {
        config(['services.cron.secret' => 'vercel-cron-secret-123']);

        $this->getJson('/api/cron/reminders')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer wrong')->getJson('/api/cron/reminders')->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer vercel-cron-secret-123')
            ->getJson('/api/cron/reminders')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->withHeader('Authorization', 'Bearer vercel-cron-secret-123')
            ->getJson('/api/cron/digest')
            ->assertOk()
            ->assertJsonPath('task', 'jobs:send-digest');
    }
}
