<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\JournalRequest;
use App\Models\Account;
use App\Models\Journal;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman anggota — Jurnal/penelitian (Tahap 07, Kader/Pendekar). */
class JournalController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'review_status' => ['nullable', 'string', 'in:'.implode(',', Journal::STATUSES)],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $journals = $this->achievements->visibleJournals($request->user(), [
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'review_status' => $request->query('review_status'),
        ], 15);

        return view('journals.index', [
            'journals' => $journals,
            'filters' => $request->only(['q', 'category', 'review_status']),
            'canSubmit' => Gate::allows('journal.submit'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('journal.submit');

        return view('journals.create', ['members' => $this->coAuthorOptions()]);
    }

    public function store(JournalRequest $request): RedirectResponse
    {
        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'journals')
            : null;

        $journal = $this->achievements->createJournal(
            $request->user(),
            $request->safe()->except(['file', 'co_author_ids']),
            $request->validated('co_author_ids') ?? [],
            $asset,
        );

        return redirect()->route('journals.show', $journal)
            ->with('status', 'Jurnal berhasil disimpan sebagai draft.');
    }

    public function show(Journal $journal): View
    {
        $this->authorize('viewJournal', $journal);

        return view('journals.show', ['journal' => $journal]);
    }

    public function edit(Journal $journal): View
    {
        $this->authorize('manageOwnJournal', $journal);

        return view('journals.edit', [
            'journal' => $journal,
            'members' => $this->coAuthorOptions(),
            'selectedCoAuthors' => $journal->authors()->pluck('account_id')->all(),
        ]);
    }

    public function update(JournalRequest $request, Journal $journal): RedirectResponse
    {
        $this->authorize('manageOwnJournal', $journal);

        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'journals')
            : null;

        $this->achievements->updateJournal(
            $journal,
            $request->safe()->except(['file', 'co_author_ids']),
            $request->user(),
            $request->has('co_author_ids') ? ($request->validated('co_author_ids') ?? []) : null,
            $asset,
        );

        return redirect()->route('journals.show', $journal)
            ->with('status', 'Jurnal berhasil diubah.');
    }

    public function submit(Request $request, Journal $journal): RedirectResponse
    {
        $this->authorize('manageOwnJournal', $journal);

        $this->achievements->submitJournal($journal, $request->user());

        return redirect()->route('journals.show', $journal)
            ->with('status', 'Jurnal berhasil diajukan untuk ditinjau.');
    }

    /** Daftar akun yang dapat dipilih sebagai penulis tambahan (Kader/Pendekar aktif). */
    private function coAuthorOptions(): array
    {
        return Account::query()
            ->where('status', Account::STATUS_ACTIVE)
            ->whereHas('member.level', fn ($q) => $q->whereIn('group_name', ['kader', 'pendekar']))
            ->with('member')
            ->orderBy('nbdts')
            ->get()
            ->map(fn (Account $a): array => [
                'id' => $a->id,
                'label' => ($a->member?->full_name ?? $a->nbdts).' ('.$a->nbdts.')',
            ])->all();
    }
}
