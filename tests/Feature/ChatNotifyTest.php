<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ChatNotifyTest extends TestCase
{
    use RefreshDatabase;
    public function test_chat_notifies_and_clears(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $res = User::where('email','resident@mhv.test')->first();
        $staff = User::where('email','staff@mhv.test')->first();
        foreach (['hi','hello'] as $b) $this->actingAs($res)->postJson("/reservation-chat/{$res->id}", ['body'=>$b])->assertOk();
        $this->assertSame(1, $staff->unreadNotifications()->count());
        $this->assertSame(0, $res->unreadNotifications()->count());
        $this->actingAs($staff)->getJson('/reservation-chat/threads')->assertJsonPath('notif_unread', 1);
        $this->actingAs($staff)->getJson("/reservation-chat/{$res->id}")->assertOk()->assertJsonPath('messages.1.body','hello');
        $this->assertSame(0, $staff->unreadNotifications()->count());
        $this->actingAs($staff)->postJson("/reservation-chat/{$res->id}", ['body'=>'ok'])->assertOk();
        $this->assertSame(1, $res->unreadNotifications()->count());
        $this->actingAs($res)->get('/')->assertOk()->assertSee('sideChatBadge', false)->assertSee('chGalBtn', false);
    }
}
