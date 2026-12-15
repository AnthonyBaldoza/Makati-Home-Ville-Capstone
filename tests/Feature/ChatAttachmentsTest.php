<?php

namespace Tests\Feature;

use App\Models\ReservationChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class ChatAttachmentsTest extends TestCase
{
    use RefreshDatabase, MakesUsers;

    public function test_lists_only_attachments_and_blocks_other_residents(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $resident = \App\Models\User::where('email', 'resident@mhv.test')->first();
        $other = \App\Models\User::factory()->create(['role_id' => $resident->role_id]);
        $base = ['resident_id' => $resident->id, 'sender_id' => $resident->id, 'body' => ''];
        ReservationChatMessage::create($base);
        ReservationChatMessage::create($base + ['attachment_path' => 'x/a.png', 'attachment_name' => 'a.png', 'attachment_mime' => 'image/png']);

        $this->actingAs($resident)->getJson("/reservation-chat/{$resident->id}/attachments")
            ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.kind', 'image');
        $this->actingAs($other)->getJson("/reservation-chat/{$resident->id}/attachments")->assertForbidden();
    }
}
