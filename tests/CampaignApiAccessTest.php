<?php

namespace Mydnic\Kanpen\Test;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Mydnic\Kanpen\Models\Campaign;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\Test;

class CampaignApiAccessTest extends TestCase
{
    protected function groupsOnly($app): void
    {
        $app->get('config')->set('kanpen.campaigns', ['enabled' => true, 'middleware' => ['web', 'api']]);
    }

    protected function singleString($app): void
    {
        $app->get('config')->set('kanpen.campaigns', ['enabled' => true, 'middleware' => 'api']);
    }

    protected function noMiddleware($app): void
    {
        $app->get('config')->set('kanpen.campaigns', ['enabled' => true, 'middleware' => []]);
    }

    protected function withAuth($app): void
    {
        $app->get('config')->set('kanpen.campaigns', ['enabled' => true, 'middleware' => ['api', 'auth']]);
    }

    protected function disabledWithAuth($app): void
    {
        $app->get('config')->set('kanpen.campaigns', ['enabled' => false, 'middleware' => ['api', 'auth']]);
    }

    #[Test]
    public function the_default_config_does_not_expose_the_campaign_api(): void
    {
        $this->assertGuestGets(404);
        $this->assertTrue(Route::has('kanpen.unsubscribe'));
        $this->assertTrue(Route::has('kanpen.api.store'));
    }

    #[Test]
    #[DefineEnvironment('groupsOnly')]
    public function the_route_groups_alone_do_not_expose_it(): void
    {
        $this->assertGuestGets(404);
    }

    #[Test]
    #[DefineEnvironment('singleString')]
    public function a_single_group_as_a_string_does_not_expose_it(): void
    {
        $this->assertGuestGets(404);
    }

    #[Test]
    #[DefineEnvironment('noMiddleware')]
    public function an_empty_list_does_not_expose_it(): void
    {
        $this->assertGuestGets(404);
    }

    #[Test]
    #[DefineEnvironment('withAuth')]
    public function a_guest_is_rejected_once_auth_is_configured(): void
    {
        $this->assertGuestGets(401);
    }

    #[Test]
    #[DefineEnvironment('disabledWithAuth')]
    public function the_enabled_flag_still_turns_it_off(): void
    {
        $this->assertGuestGets(404);
    }

    private function assertGuestGets(int $status): void
    {
        Mail::fake();
        Queue::fake();

        $campaign = Campaign::create(['name' => 'Private', 'subject' => 'Private', 'status' => 'draft']);
        $url = '/kanpen-api/campaigns';

        $this->getJson($url)->assertStatus($status);
        $this->postJson($url, ['name' => 'New', 'subject' => 'New'])->assertStatus($status);
        $this->getJson("{$url}/{$campaign->id}")->assertStatus($status);
        $this->putJson("{$url}/{$campaign->id}", ['name' => 'Changed'])->assertStatus($status);
        $this->deleteJson("{$url}/{$campaign->id}")->assertStatus($status);
        $this->postJson("{$url}/{$campaign->id}/send")->assertStatus($status);
        $this->postJson("{$url}/{$campaign->id}/test", ['email' => 'a@example.com'])->assertStatus($status);

        $this->assertSame(['Private'], Campaign::pluck('name')->all());
        Mail::assertNothingOutgoing();
        Queue::assertNothingPushed();
    }
}
