<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserBookShelf;
use Illuminate\Support\Collection;

/**
 * Works out which books sit on which branch of a reader's tree.
 *
 * The tree always has at least MIN_BRANCHES branches and grows one branch
 * taller for every three books. The owner also gets one empty "sprouting"
 * branch at the top to grow into.
 */
class BookTree
{
    public const MIN_BRANCHES = 3;

    /**
     * @param  Collection<int, UserBookShelf>  $items
     * @param  array<int, int>  $capacities  slot => how many books fit, where it isn't the usual 3
     * @return Collection<int, array{slot: int, title: string, items: Collection<int, UserBookShelf>, sprouting: bool}>
     */
    public static function build(User $owner, Collection $items, bool $isOwner, ?int $fixedShelves = null, array $capacities = []): Collection
    {
        $capacity = fn (int $slot) => $capacities[$slot] ?? UserBookShelf::MAX_BOOKS_PER_SHELF;
        $bySlot = [];
        $overflow = [];

        // Keep each book where the reader put it; anything that does not fit
        // (legacy data, or a full branch) goes onto the first branch with room.
        foreach ($items->sortBy([['shelf_slot', 'asc'], ['shelf_order', 'asc'], ['id', 'asc']]) as $item) {
            $slot = (int) $item->shelf_slot;
            if ($slot < UserBookShelf::MAX_SHELVES && count($bySlot[$slot] ?? []) < $capacity($slot)) {
                $bySlot[$slot][] = $item;
            } else {
                $overflow[] = $item;
            }
        }

        foreach ($overflow as $item) {
            $slot = 0;
            while (count($bySlot[$slot] ?? []) >= $capacity($slot)) {
                $slot++;
            }
            $item->shelf_slot = $slot;
            $bySlot[$slot][] = $item;
        }

        $highestUsed = empty($bySlot) ? -1 : max(array_keys($bySlot));
        $branchCount = max($fixedShelves ?? self::MIN_BRANCHES, $highestUsed + 1);

        // Give the owner a fresh branch to grow into once the top one is in use.
        if ($isOwner && $highestUsed === $branchCount - 1 && $branchCount < UserBookShelf::MAX_SHELVES) {
            $branchCount++;
        }

        // The tree picture shows 7 planks and grows two planks at a time.
        // Photo shelves have a fixed number of shelves; extra ones go below the picture.
        $branchCount = $fixedShelves === null
            ? TreeBackdrop::shelvesFor(min($branchCount, UserBookShelf::MAX_SHELVES - 1))
            : min($branchCount, UserBookShelf::MAX_SHELVES);

        return collect(range(0, $branchCount - 1))->map(fn (int $slot) => [
            'slot' => $slot,
            'title' => $owner->getTreeShelfName($slot),
            'items' => collect($bySlot[$slot] ?? [])->values(),
            'capacity' => $capacity($slot),
            'sprouting' => $isOwner && $slot === $branchCount - 1 && empty($bySlot[$slot]),
        ]);
    }

    /** A friendly name for how grown the tree is. */
    public static function stage(int $bookCount): array
    {
        return match (true) {
            $bookCount >= 30 => [__('Ancient arbor'), __('A towering tree full of stories.')],
            $bookCount >= 18 => [__('Grand oak'), __('Your canopy is filling out beautifully.')],
            $bookCount >= 9 => [__('Young oak'), __('New branches are reaching for the sky.')],
            $bookCount >= 1 => [__('Sapling'), __('Every book you shelve helps it grow.')],
            default => [__('Seedling'), __('Shelve your first book to start growing.')],
        };
    }
}
