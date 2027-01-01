<?php

namespace App\Modules\ExamSettings\Http;

use App\Models\User;
use App\Modules\ExamSettings\Application\Actions\DeleteRecord;
use App\Modules\ExamSettings\Application\Actions\SaveRecord;
use App\Modules\ExamSettings\Domain\SettingList;
use App\Modules\ExamSettings\Models\ListItem;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The simple lists of the exam settings, one page for each.
 */
class ListItemController
{
    public function index(SettingList $list): Response
    {
        return Inertia::render('modules/exam-settings/pages/list', [
            'list' => $list->value,
            'items' => ListItem::query()->where('list', $list)->orderBy('id')->get()
                ->map(fn (ListItem $item): array => ['uuid' => $item->uuid, 'name' => $item->name, 'selected' => $item->is_selected])
                ->all(),
        ]);
    }

    public function store(SaveListItemRequest $request, SettingList $list, SaveRecord $save, #[CurrentUser] User $user): RedirectResponse
    {
        $save->handle($user, new ListItem, ['list' => $list, 'name' => (string) $request->string('name')]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added.')]);

        return back();
    }

    public function update(SaveListItemRequest $request, SettingList $list, ListItem $item, SaveRecord $save, #[CurrentUser] User $user): RedirectResponse
    {
        abort_if($item->list !== $list, 404);

        $save->handle($user, $item, ['name' => (string) $request->string('name')]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Changes saved.')]);

        return back();
    }

    /** Ticks an entry or clears its tick; several may be ticked. */
    public function select(Request $request, SettingList $list, ListItem $item, SaveRecord $save, #[CurrentUser] User $user): RedirectResponse
    {
        abort_if($item->list !== $list, 404);
        $request->validate(['selected' => ['required', 'boolean']]);

        $save->handle($user, $item, ['is_selected' => $request->boolean('selected')]);

        return back();
    }

    public function destroy(SettingList $list, ListItem $item, DeleteRecord $delete, #[CurrentUser] User $user): RedirectResponse
    {
        abort_if($item->list !== $list, 404);

        $delete->handle($user, $item);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deleted.')]);

        return back();
    }
}
