<?php

namespace Tests;

use App\Models\Campus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function category(): EventCategory
    {
        return EventCategory::firstOrCreate(['campus_id' => null, 'slug' => 'seminar'], ['name' => 'Seminar', 'icon' => 'bi-mic', 'is_active' => true]);
    }

    protected function campus(array $o = []): Campus { return Campus::factory()->create($o); }
    protected function superAdmin(): User { return User::factory()->superAdmin()->create(); }
    protected function admin(Campus $c): User { return User::factory()->adminKampus()->create(['campus_id' => $c->id]); }
    protected function student(Campus $c, array $o = []): User { return User::factory()->create(['campus_id' => $c->id] + $o); }

    protected function event(Campus $c, User $admin, array $o = []): Event
    {
        return Event::factory()->create(['campus_id' => $c->id, 'category_id' => $this->category()->id, 'created_by' => $admin->id] + $o);
    }

    protected function facility(Campus $c, array $o = []): Facility { return Facility::factory()->create(['campus_id' => $c->id] + $o); }
}
