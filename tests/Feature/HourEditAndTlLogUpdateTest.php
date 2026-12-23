<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskHourAllotment;
use App\Models\TaskLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HourEditAndTlLogUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pm;
    private User $tl;
    private User $otherTl;
    private User $emp;
    private Project $project;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->pm = User::factory()->create(['role' => 'project_manager', 'status' => 'active']);
        $this->tl = User::factory()->create(['role' => 'team_leader', 'status' => 'active', 'reports_to' => $this->pm->id]);
        $this->otherTl = User::factory()->create(['role' => 'team_leader', 'status' => 'active', 'reports_to' => $this->pm->id]);
        $this->emp = User::factory()->create(['role' => 'employee', 'status' => 'active', 'reports_to' => $this->tl->id]);

        $this->project = Project::create([
            'name' => 'Alpha Project',
            'project_manager_id' => $this->pm->id,
            'status' => 'active',
        ]);

        $this->task = Task::create([
            'project_id' => $this->project->id,
            'title' => 'Sample Task',
            'assigned_to' => $this->tl->id,
            'employee_id' => $this->emp->id,
            'created_by' => $this->pm->id,
            'status' => 'in_progress',
            'priority' => 'medium',
        ]);
    }

    public function test_admin_can_edit_approved_hours_after_approval(): void
    {
        $allotment = TaskHourAllotment::create([
            'task_id' => $this->task->id,
            'requested_by' => $this->pm->id,
            'decided_by' => $this->admin->id,
            'requested_hours' => 10,
            'approved_hours' => 10,
            'status' => 'approved',
            'note' => 'Initial request',
            'admin_note' => 'Approved 10h',
            'decided_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/hour-requests/{$allotment->id}/hours", [
            'approved_hours' => 16.5,
            'admin_note' => 'Increased to 16.5h',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $allotment->refresh();
        $this->assertEquals(16.5, (float) $allotment->approved_hours);
        $this->assertSame('Increased to 16.5h', $allotment->admin_note);
    }

    public function test_admin_cannot_reduce_approved_hours_below_logged_hours(): void
    {
        $allotment = TaskHourAllotment::create([
            'task_id' => $this->task->id,
            'requested_by' => $this->pm->id,
            'decided_by' => $this->admin->id,
            'requested_hours' => 10,
            'approved_hours' => 10,
            'status' => 'approved',
            'note' => 'Initial request',
            'decided_at' => now(),
        ]);

        TaskLog::create([
            'task_id' => $this->task->id,
            'user_id' => $this->emp->id,
            'log_date' => now()->toDateString(),
            'hours' => 6,
            'note' => 'Logged 6 hours',
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/hour-requests/{$allotment->id}/hours", [
            'approved_hours' => 4,
        ]);

        $response->assertSessionHasErrors('approved_hours');
        $this->assertEquals(10.0, (float) $allotment->fresh()->approved_hours);
    }

    public function test_admin_cannot_edit_non_approved_allotment(): void
    {
        $pending = TaskHourAllotment::create([
            'task_id' => $this->task->id,
            'requested_by' => $this->pm->id,
            'requested_hours' => 8,
            'status' => 'pending',
            'note' => 'Waiting',
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/hour-requests/{$pending->id}/hours", [
            'approved_hours' => 8,
        ]);

        $response->assertSessionHas('error');
        $this->assertNull($pending->fresh()->approved_hours);
    }

    public function test_non_admin_cannot_edit_approved_hours(): void
    {
        $allotment = TaskHourAllotment::create([
            'task_id' => $this->task->id,
            'requested_by' => $this->pm->id,
            'decided_by' => $this->admin->id,
            'requested_hours' => 10,
            'approved_hours' => 10,
            'status' => 'approved',
            'note' => 'Initial request',
            'decided_at' => now(),
        ]);

        $this->actingAs($this->pm)
            ->patch("/admin/hour-requests/{$allotment->id}/hours", ['approved_hours' => 12])
            ->assertRedirect();

        $this->assertEquals(10.0, (float) $allotment->fresh()->approved_hours);
    }

    public function test_tl_can_update_employee_working_details(): void
    {
        TaskHourAllotment::create([
            'task_id' => $this->task->id,
            'requested_by' => $this->pm->id,
            'decided_by' => $this->admin->id,
            'requested_hours' => 10,
            'approved_hours' => 10,
            'status' => 'approved',
            'note' => 'Approved',
            'decided_at' => now(),
        ]);

        $log = TaskLog::create([
            'task_id' => $this->task->id,
            'user_id' => $this->emp->id,
            'log_date' => now()->subDay()->toDateString(),
            'hours' => 2,
            'note' => 'Old note',
            'page_url' => 'https://example.com/old',
        ]);

        $response = $this->actingAs($this->tl)->patch("/tl/tasks/{$this->task->id}/logs/{$log->id}", [
            'log_date' => now()->toDateString(),
            'hours' => 3.5,
            'note' => 'Updated work details by TL',
            'page_url' => 'https://example.com/updated',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $log->refresh();
        $this->assertEquals(3.5, (float) $log->hours);
        $this->assertSame('Updated work details by TL', $log->note);
        $this->assertSame('https://example.com/updated', $log->page_url);
        $this->assertSame(now()->toDateString(), $log->log_date->toDateString());
    }

    public function test_tl_cannot_update_log_beyond_approved_hours(): void
    {
        TaskHourAllotment::create([
            'task_id' => $this->task->id,
            'requested_by' => $this->pm->id,
            'decided_by' => $this->admin->id,
            'requested_hours' => 5,
            'approved_hours' => 5,
            'status' => 'approved',
            'note' => 'Approved',
            'decided_at' => now(),
        ]);

        $log = TaskLog::create([
            'task_id' => $this->task->id,
            'user_id' => $this->emp->id,
            'log_date' => now()->toDateString(),
            'hours' => 2,
            'note' => 'Work',
        ]);

        $response = $this->actingAs($this->tl)->patch("/tl/tasks/{$this->task->id}/logs/{$log->id}", [
            'log_date' => now()->toDateString(),
            'hours' => 6,
            'note' => 'Too many hours',
        ]);

        $response->assertSessionHasErrors('hours');
        $this->assertEquals(2.0, (float) $log->fresh()->hours);
    }

    public function test_other_tl_cannot_update_employee_working_details(): void
    {
        $log = TaskLog::create([
            'task_id' => $this->task->id,
            'user_id' => $this->emp->id,
            'log_date' => now()->toDateString(),
            'hours' => 2,
            'note' => 'Work',
        ]);

        $this->actingAs($this->otherTl)->patch("/tl/tasks/{$this->task->id}/logs/{$log->id}", [
            'log_date' => now()->toDateString(),
            'hours' => 3,
            'note' => 'Hacked',
        ])->assertForbidden();
    }

    public function test_tl_cannot_update_working_details_when_task_is_done(): void
    {
        $this->task->update(['status' => 'done']);

        $log = TaskLog::create([
            'task_id' => $this->task->id,
            'user_id' => $this->emp->id,
            'log_date' => now()->toDateString(),
            'hours' => 2,
            'note' => 'Work',
        ]);

        $response = $this->actingAs($this->tl)->patch("/tl/tasks/{$this->task->id}/logs/{$log->id}", [
            'log_date' => now()->toDateString(),
            'hours' => 3,
            'note' => 'Should fail',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(2.0, (float) $log->fresh()->hours);
    }
}
