<?php

namespace App\Http\Controllers\Projects;

use App\Enums\GuaranteeType;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The project's Contract tab: project details, contract terms and the
 * guarantees given to the client (D16 A).
 */
class ProjectContractController extends Controller
{
    public function __invoke(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        $user = $request->user();
        $dateFormat = $user->company->date_format;
        $project->load('creator:id,name');

        return Inertia::render('projects/Contract', [
            'project' => ProjectHeader::for($project, $user),
            'details' => [
                'description' => $project->description,
                'contract_number' => $project->contract_number,
                'consultant' => $project->consultant_name,
                'contract_type' => $project->contract_type?->label(),
                'start_date' => $project->start_date?->format($dateFormat),
                'expected_completion_date' => $project->expected_completion_date?->format($dateFormat),
                'revised_completion_date' => $project->revised_completion_date?->format($dateFormat),
                'actual_completion_date' => $project->actual_completion_date?->format($dateFormat),
                'includes_vat' => $project->contract_value_includes_vat,
                'retention_percent' => $project->retention_percent,
                'defects_liability_months' => $project->defects_liability_months,
                'defects_liability_ends_on' => $project->defectsLiabilityEndsOn()?->format($dateFormat),
                'advance_payment' => $project->advance_payment_amount === null ? null : Money::of($project->advance_payment_amount)->toDisplay(),
                'advance_recovery_percent' => $project->advance_recovery_percent,
                'created_by' => $project->creator->name,
                'created_at' => $project->created_at?->format($dateFormat),
            ],
            'guarantees' => $project->guarantees()->orderBy('expires_on')->get()->map(fn (ProjectGuarantee $guarantee): array => [
                'id' => $guarantee->id,
                'type' => $guarantee->type->value,
                'type_label' => $guarantee->type->label(),
                'reference' => $guarantee->reference,
                'issuer' => $guarantee->issuer,
                'amount' => Money::of($guarantee->amount)->toDisplay(),
                'amount_input' => Money::of($guarantee->amount)->toDecimal(0),
                'issued_on' => $guarantee->issued_on?->toDateString(),
                'expires_on' => $guarantee->expires_on->toDateString(),
                'expires_on_display' => $guarantee->expires_on->format($dateFormat),
                'released_on' => $guarantee->released_on?->toDateString(),
                'standing' => $guarantee->standing(),
            ]),
            'guaranteeTypes' => GuaranteeType::options(),
        ]);
    }
}
