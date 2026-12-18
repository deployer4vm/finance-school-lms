@php($workflowLabels = \SynApps\Modules\Academy\Models\CourseVersion::WORKFLOW_LABELS + ['archived' => 'Archived', 'changes_requested' => 'Changes requested'])
<span class="fs-status fs-status-{{ $status }}">{{ $workflowLabels[$status] ?? 'No version' }}</span>
