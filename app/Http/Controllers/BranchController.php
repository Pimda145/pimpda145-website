<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BranchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman anggota — Cabang latihan (Tahap 06). */
class BranchController extends Controller
{
    public function __construct(
        private readonly BranchService $branches,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Branch::class);

        $query = Branch::query()->orderBy('name');

        if ($request->query('q') !== null) {
            $query->where('name', 'like', '%'.$request->query('q').'%');
        }

        $myBranchIds = $this->branches->accessibleBranchIds($request->user());

        return view('branches.index', [
            'branches' => $query->paginate(15),
            'myBranchIds' => $myBranchIds,
            'filters' => $request->only(['q']),
        ]);
    }

    public function show(Branch $branch): View
    {
        $this->authorize('view', $branch);

        $account = auth()->user();
        $canManage = $this->branches->canManageBranch($account, $branch);

        return view('branches.show', [
            'branch' => $branch,
            'canManage' => $canManage,
            'roster' => $canManage
                ? $branch->activeMemberships()->with(['member.level', 'member.account'])->orderBy('start_date')->get()
                : collect(),
            'sessions' => $branch->sessions()->orderByDesc('starts_at')->limit(10)->get(),
            'evaluations' => $branch->evaluations()->with(['member.level'])->orderByDesc('evaluation_date')->limit(10)->get()
                ->filter(fn ($evaluation) => $this->branches->canViewEvaluation($account, $evaluation)),
        ]);
    }
}
