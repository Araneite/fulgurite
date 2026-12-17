<?php

namespace Tests\Feature;

use App\Enums\Job\JobRunStatus;
use App\Models\BackupJob;
use App\Models\CopyJob;
use App\Models\Job;
use App\Models\JobRun;
use App\Models\JobSchedule;
use App\Models\Repository;
use App\Models\RestoreLog;
use App\Models\RetentionPolicy;
use App\Models\SshHostTrust;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class BackupModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_create_connected_backup_and_copy_jobs(): void
    {
        $backup = Job::factory()->create();
        $copy = Job::factory()->copy()->create();

        $this->assertInstanceOf(BackupJob::class, $backup->jobable);
        $this->assertTrue($backup->jobable->job->is($backup));
        $this->assertSame($backup->project_id, $backup->sourceHost->project->id);
        $this->assertSame($backup->project_id, $backup->destinationRepository->project->id);
        $this->assertNotNull($backup->sourceHost->sshKey->privateKeyReference);

        $this->assertInstanceOf(CopyJob::class, $copy->jobable);
        $this->assertTrue($copy->jobable->job->is($copy));
        $this->assertSame($copy->project_id, $copy->jobable->sourceRepo->project_id);
        $this->assertSame($copy->project_id, $copy->jobable->host->project_id);
    }

    public function test_job_run_history_keeps_deleted_resources_and_the_deleting_user(): void
    {
        $run = JobRun::factory()->create();
        $repository = $run->snapshotRepo;
        $job = $run->job;
        $actor = User::factory()->create();
        $this->actingAs($actor);

        $repository->delete();
        $job->delete();
        $run = $run->fresh();

        $this->assertSame(JobRunStatus::success, $run->status);
        $this->assertIsArray($run->details_json);
        $this->assertNotNull($run->created_at);
        $this->assertTrue($run->job->trashed());
        $this->assertTrue($run->snapshotRepo->trashed());
        $this->assertSame($actor->id, $run->job->deleted_by);
        $this->assertSame($actor->id, $run->snapshotRepo->deleted_by);
        $this->assertNull(Repository::find($repository->id));
    }

    public function test_schedule_can_be_shared_but_cross_project_links_are_rejected(): void
    {
        $schedule = JobSchedule::factory()->create();
        $jobs = Job::factory()->count(2)->create(['project_id' => $schedule->project_id]);
        $jobs->each(fn (Job $job) => $schedule->attachJob($job));
        $schedule->attachJob($jobs->first());

        $this->assertCount(2, JobSchedule::with('jobs')->findOrFail($schedule->id)->jobs);
        $this->assertTrue($jobs->first()->schedules->first()->is($schedule));

        $this->expectException(InvalidArgumentException::class);
        $schedule->attachJob(Job::factory()->create());
    }

    public function test_private_retention_policy_cannot_be_applied_to_another_project(): void
    {
        $job = Job::factory()->create();
        $policy = RetentionPolicy::factory()->create();
        $global = RetentionPolicy::factory()->system()->create();

        $this->assertTrue($global->isUsableByProject($job->project_id));
        $this->assertFalse($policy->isUsableByProject($job->project_id));

        $this->expectException(DomainException::class);
        $job->jobable->update(['retention_policy_id' => $policy->id]);
    }

    public function test_remote_restore_and_ssh_approval_use_their_project(): void
    {
        $restore = RestoreLog::factory()->remote()->create();
        $pending = SshHostTrust::factory()->create(['project_id' => $restore->project_id]);
        $approved = SshHostTrust::factory()->approved()->create(['project_id' => $restore->project_id]);

        $this->assertSame($restore->project_id, $restore->host->project_id);
        $this->assertFalse($restore->host->restore_origin_enabled);
        $this->assertFalse($pending->trustsFingerprint($pending->detected_fingerprint));
        $this->assertTrue($approved->trustsFingerprint($approved->approved_fingerprint));
        $approved->update(['detected_fingerprint' => $pending->detected_fingerprint]);
        $this->assertSame('pending', $approved->status);
        $this->assertFalse($approved->trustsFingerprint($approved->approved_fingerprint));
        $approved->approveDetectedFingerprint($approved->approver, $approved->detected_key_type, $approved->detected_fingerprint);
        $this->assertTrue($approved->trustsFingerprint($pending->detected_fingerprint));
    }
}
