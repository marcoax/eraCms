<?php

namespace Tests\Unit;

use App\eraCms\Tools\PreviousNextItem;
use App\Models\Project;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreviousNextItemTest extends TestCase
{
    private function item(int $id): Project
    {
        $item = new Project;
        $item->id = $id;

        return $item;
    }

    /**
     * @return Collection<int, Project>
     */
    private function sequence(int ...$ids): Collection
    {
        return collect($ids)->map(fn (int $id): Project => $this->item($id));
    }

    #[Test]
    public function the_neighbours_are_the_items_before_and_after_the_current_one(): void
    {
        $sequence = $this->sequence(3, 1, 2);

        $neighbours = PreviousNextItem::around($this->item(1), $sequence);

        $this->assertSame($sequence[0], $neighbours['previous']);
        $this->assertSame($sequence[2], $neighbours['next']);
    }

    #[Test]
    public function the_first_item_has_the_last_as_previous(): void
    {
        $sequence = $this->sequence(1, 2, 3);

        $neighbours = PreviousNextItem::around($this->item(1), $sequence);

        $this->assertSame($sequence[2], $neighbours['previous']);
        $this->assertSame($sequence[1], $neighbours['next']);
    }

    #[Test]
    public function the_last_item_has_the_first_as_next(): void
    {
        $sequence = $this->sequence(1, 2, 3);

        $neighbours = PreviousNextItem::around($this->item(3), $sequence);

        $this->assertSame($sequence[1], $neighbours['previous']);
        $this->assertSame($sequence[0], $neighbours['next']);
    }

    #[Test]
    public function an_item_missing_from_the_sequence_has_no_neighbours(): void
    {
        $this->assertNull(PreviousNextItem::around($this->item(9), $this->sequence(1, 2, 3)));
    }

    #[Test]
    public function an_empty_sequence_has_no_neighbours(): void
    {
        $this->assertNull(PreviousNextItem::around($this->item(1), collect()));
    }

    #[Test]
    public function an_item_alone_in_the_sequence_has_no_neighbours(): void
    {
        $this->assertNull(PreviousNextItem::around($this->item(1), $this->sequence(1)));
    }
}
