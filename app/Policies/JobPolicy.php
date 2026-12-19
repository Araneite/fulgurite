<?php

namespace App\Policies;

use App\Enums\Job\JobPermissions;
use App\Enums\Secret\SecretRefUsage;
use App\Models\BackupJob;
use App\Models\CopyJob;
use App\Models\Host;
use App\Models\RetentionPolicy;
use App\Models\Job;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class JobPolicy
{
    
    public function __construct(
        private readonly PermissionChecker $permissions
    ) {}
    
    public function viewAny(User $user, ?Project $project = null): bool {
        if ($project !== null) {
            return $this->permissions->allows(
                user: $user,
                permission: JobPermissions::list->value,
                project: $project
            );
        }
        
        return $this->permissions->hasSystemPermission($user, JobPermissions::list->value)
            || $this->permissions->authorizedProjectIds($user, JobPermissions::list->value) !== [];
    }
    
    public function view(User $user, Job $job): bool {
        return $this->allowsOnJob($user, $job, JobPermissions::view->value);
    }
    
    public function run(User $user, Job $job): bool {
        return $this->allowsOnJob($user, $job, JobPermissions::run->value);
    }
    
    public function create(User $user, Project $project): bool {
        return $this->permissions->allows(
            user: $user,
            permission: JobPermissions::create->value,
            project: $project
        );
    }
    
    public function update(User $user, Job $job, array $changes = []): bool {
        return array_diff(array_keys($changes), ['name']) === []
            && $this->allowsOnJob($user, $job, JobPermissions::update->value);
    }
    
    public function delete(User $user, Job $job): bool {
        return $this->allowsOnJob($user, $job, JobPermissions::delete->value);
    }
    
    public function restore(User $user, Job $job): bool {
        return $this->allowsOnJob($user, $job, JobPermissions::restore->value)
            && (!$job->enabled || !$job->schedules()->where('enabled', true)->exists() || $this->enable($user, $job));
    }
    
    public function forceDelete(User $user, Job $job): bool {
        return $this->permissions->hasSystemPermission($user, JobPermissions::forceDelete->value);
    }
    
    
    public function enable(User $user, Job $job): bool {
        return $this->allowsOnJob($user, $job, JobPermissions::enable->value);
    }
    
    public function disable(User $user, Job $job): bool {
        return $this->allowsOnJob($user, $job, JobPermissions::disable->value);
    }
    
    public function createConfigured(User $user, Project $project, Job $draft, BackupJob|CopyJob $configuration): bool
    {
        return !$draft->exists && !$configuration->exists && $draft->project_id === $project->getKey()
            && $draft->jobable_type === $configuration->getMorphClass() && $draft->jobable_id === null
            && $this->create($user, $project)
            && (!$draft->enabled || $this->permissions->allows($user, JobPermissions::enable->value, $project))
            && $this->configurationAllowed($user, $project, $draft, $configuration);
    }

    public function updateConfiguration(User $user, Job $job, array $jobChanges, array $configurationChanges): bool
    {
        if (!$this->update($user, $job) || $job->trashed()
            || array_diff(array_keys($jobChanges), ['name', 'source_host_id', 'destination_repo_id']) !== []) {
            return false;
        }

        $configuration = $job->jobable()->first();
        if (!($configuration instanceof BackupJob || $configuration instanceof CopyJob)) {
            return false;
        }

        $allowed = array_diff($configuration->getFillable(), ['schedule_enabled']);
        if (array_diff(array_keys($configurationChanges), $allowed) !== []) {
            return false;
        }

        $proposed = clone $job;
        $proposed->fill($jobChanges);
        $configuration->fill($configurationChanges);
        $operational = array_diff(array_keys($proposed->getDirty() + $configuration->getDirty()), ['name', 'description']);
        if ($operational !== [] && $job->enabled && $job->schedules()->where('enabled', true)->exists()
            && !$this->enable($user, $job)) {
            return false;
        }

        return $this->configurationAllowed($user, $job->project, $proposed, $configuration);
    }

    private function configurationAllowed(User $user, Project $project, Job $job, BackupJob|CopyJob $configuration): bool
    {
        $source = $job->sourceHost()->first();
        $destination = $job->destinationRepository()->first();
        if (($job->source_host_id !== null && $source?->project_id !== $project->getKey())
            || ($job->destination_repo_id !== null && $destination?->project_id !== $project->getKey())) {
            return false;
        }

        if ($configuration instanceof BackupJob) {
            $policy = $configuration->retentionPolicy()->first();
            $override = $configuration->isDirty('retention_override_json')
                && ($configuration->exists || !empty($configuration->retention_override_json));
            $disable = $configuration->exists && (
                ($configuration->isDirty('retention_enabled') && !$configuration->retention_enabled)
                || ($configuration->isDirty('retention_policy_id') && $configuration->retention_policy_id === null)
            );

            return $source !== null && $destination !== null
                && ($configuration->retention_policy_id === null || ($policy && $user->can('useInJob', [$policy, $project])))
                && (!($override || $disable) || $user->can('overrideInJob', [RetentionPolicy::class, $project]));
        }

        $repo = $configuration->sourceRepo()->first();
        $host = $configuration->host()->first();
        if ($repo?->project_id !== $project->getKey() || $host?->project_id !== $project->getKey()
            || $configuration->repo_src_password_ref === null || $configuration->repo_dest_password_ref === null
            || $configuration->src_ssh_key_ref === null || $configuration->dest_ssh_key_ref === null) {
            return false;
        }

        foreach ([[$configuration->repo_src_password_ref, $repo], [$configuration->repo_dest_password_ref, $destination]] as [$id, $owner]) {
            if ($id !== null && !$owner?->passwordReferences()->whereKey($id)->exists()) {
                return false;
            }
        }

        return $this->hostCredentialsMatch($source, $configuration->src_ssh_key_ref, $configuration->src_sudo_password_ref)
            && $this->hostCredentialsMatch($host, $configuration->dest_ssh_key_ref, $configuration->dest_sudo_password_ref);
    }

    private function hostCredentialsMatch(?Host $host, ?int $sshKey, ?int $sudoPassword): bool
    {
        if ($sshKey !== null) {
            $key = $host?->sshKey()->first();
            if ($key?->getKey() !== $sshKey || $key->privateKeyReference()->first()?->usage !== SecretRefUsage::privateKey) {
                return false;
            }
        }

        return $sudoPassword === null || ($host?->sudo_pass_ref === $sudoPassword
            && $host->sudoPasswordReference()->first()?->usage === SecretRefUsage::sudoPassword);
    }

    private function allowsOnJob(User $user, Job $job, string $permission): bool {
        $project = $job->project;
        
        return $project !== null
            && $this->permissions->allows(
                user: $user,
                permission: $permission,
                project: $project
            );
    }
}
