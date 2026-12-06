<?php

namespace App\Http\Livewire;

use App\Models\pricelist;
use App\Models\ItemCategory;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class Pricelistliveware extends Component
{
    
    use WithPagination;
    protected $paginationTheme = 'bootstrap';
   
    public $searchTerm = "";
    public $categoryFilter = '';
    public $uncategorizedOnly = false;
    public $bulkCategory = '';
    public $selectedItems = [];

    public function updatedCategoryFilter()
    {
        $this->resetPage();
    }

    public function updatedSearchTerm()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->searchTerm = '';
        $this->categoryFilter = '';
        $this->uncategorizedOnly = false;
        $this->selectedItems = [];
        $this->bulkCategory = '';
        $this->resetPage();
    }

    public function updatedUncategorizedOnly()
    {
        $this->resetPage();
        $this->selectedItems = [];
    }

    public function bulkAssignCategory()
    {
        $this->validate([
            'bulkCategory' => 'required|integer|exists:item_categories,id',
            'selectedItems' => 'required|array|min:1',
            'selectedItems.*' => 'integer|exists:pricelists,id',
        ]);

        pricelist::whereIn('id', $this->selectedItems)->update([
            'category_id' => $this->bulkCategory,
            'category' => ItemCategory::find($this->bulkCategory)?->name,
        ]);

        $count = count($this->selectedItems);
        $this->selectedItems = [];
        $this->bulkCategory = '';
        session()->flash('success', $count . ' item(s) assigned to the selected category.');
    }

    private function smartNormalize($value): string
    {
        $text = mb_strtolower((string) $value, 'UTF-8');
        $text = str_replace(['½', '⅓', '⅔', '¼', '¾', '⅛', '⅜', '⅝', '⅞'], ['.5', '.333', '.667', '.25', '.75', '.125', '.375', '.625', '.875'], $text);
        $text = preg_replace_callback('/(\d+)\s+(\d+)\s*\/\s*(\d+)/', fn ($m) => (string) ((float) $m[1] + ((float) $m[2] / (float) $m[3])), $text);
        $text = preg_replace_callback('/(\d+)\s*\/\s*(\d+)/', fn ($m) => (string) ((float) $m[1] / (float) $m[2]), $text);
        $text = preg_replace('/[“”″]/u', '"', $text);
        $text = preg_replace('/\b(inches|inch|in)\b/u', ' ', $text);
        $text = str_replace(['"', "'"], ' ', $text);
        $text = preg_replace('/[^a-z0-9.]+/', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private function smartSearchScore(string $itemName, string $query): int
    {
        $name = $this->smartNormalize($itemName);
        $normalizedQuery = $this->smartNormalize($query);
        $terms = array_values(array_filter(explode(' ', $normalizedQuery)));
        if (!$terms) return 0;

        $tokens = explode(' ', $name);
        $queryCounts = array_count_values($terms);
        $nameCounts = array_count_values($tokens);
        $exactNameAndSize = count($terms) === count($tokens);
        foreach ($queryCounts as $term => $count) {
            if (($nameCounts[$term] ?? 0) < $count) {
                $exactNameAndSize = false;
                break;
            }
        }

        $compactName = str_replace(' ', '', $name);
        $compactQuery = str_replace(' ', '', $normalizedQuery);
        $score = $exactNameAndSize ? 10000 : (str_contains($compactName, $compactQuery) ? 4000 : 0);
        $exactMatches = 0;

        foreach ($terms as $term) {
            $numeric = (bool) preg_match('/^\d+(?:\.\d+)?$/', $term);
            $best = -1;

            foreach ($tokens as $token) {
                if ($token === $term) {
                    $best = max($best, $numeric ? 1000 : 700);
                    $exactMatches++;
                } elseif (str_starts_with($token, $term) || str_contains($token, $term)) {
                    $best = max($best, 450);
                } elseif (!$numeric && strlen($term) >= 3 && levenshtein($token, $term) <= max(1, (int) floor(strlen($term) / 4))) {
                    $best = max($best, 250);
                }
            }

            if ($best < 0) return -1;
            $score += $best;
        }

        if (!$exactNameAndSize && $exactMatches === count($terms)) {
            $score -= max(0, count($tokens) - count($terms)) * 120;
        }

        return $score;
    }

    private function smartSortKey(string $itemName): array
    {
        $text = $this->smartNormalize($itemName);
        $family = trim(preg_replace('/\b\d+(?:\.\d+)?\b/', ' ', $text));
        $family = trim(preg_replace('/\s+/', ' ', $family));
        preg_match('/\d+(?:\.\d+)?/', $text, $number);

        return [$family, isset($number[0]) ? (float) $number[0] : 999999, $text];
    }

    
  


   public function render(){ 


       $list = pricelist::with('itemCategory')->orderByDesc('id')->select('pricelists.*');

       if ($this->categoryFilter !== '') {
           $selectedCategory = ItemCategory::find($this->categoryFilter);

           $list->where(function ($query) use ($selectedCategory) {
               $query->where('category_id', $this->categoryFilter);

               // Keep older records searchable even if they have not yet been
               // linked to item_categories and only contain the old text value.
               if ($selectedCategory) {
                   $query->orWhere('category', $selectedCategory->name);
               }
           });
       }

       if ($this->uncategorizedOnly) {
           $list->where(function ($query) {
               $query->whereNull('category_id')->orWhere('category_id', 0);
           })->where(function ($query) {
               $query->whereNull('category')->orWhere('category', '');
           });
       }
        $search = trim((string) $this->searchTerm);
        $items = $list->get();
        $ranked = $items->map(function ($item) use ($search) {
            $score = $search === '' ? 0 : $this->smartSearchScore($item->itemname, $search);

            if ($search !== '' && $score < 0) {
                $fallback = $this->smartNormalize($item->id . ' ' . $item->note . ' ' . $item->unit);
                $normalizedQuery = $this->smartNormalize($search);
                $fallbackTerms = array_values(array_filter(explode(' ', $normalizedQuery)));
                $fallbackMatches = $fallback !== '' && collect($fallbackTerms)->every(fn ($term) => str_contains($fallback, $term));
                $score = $fallbackMatches ? 1800 : -1;
            }

            return ['item' => $item, 'score' => $score];
        })->filter(fn ($result) => $result['score'] >= 0)->sort(function ($left, $right) use ($search) {
            if ($search !== '' && $left['score'] !== $right['score']) {
                return $right['score'] <=> $left['score'];
            }

            [$leftFamily, $leftNumber, $leftText] = $this->smartSortKey($left['item']->itemname);
            [$rightFamily, $rightNumber, $rightText] = $this->smartSortKey($right['item']->itemname);

            return [$leftFamily, $leftNumber, $leftText, $right['item']->id]
                <=> [$rightFamily, $rightNumber, $rightText, $left['item']->id];
        })->values();

        $perPage = 200;
        $currentPage = $this->page;
        $list = new LengthAwarePaginator(
            $ranked->forPage($currentPage, $perPage)->pluck('item')->values(),
            $ranked->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'pageName' => 'page']
        );
        

        return view('livewire.pricelistliveware', [
            'pricelist'=>$list,
            'categories'=>ItemCategory::orderBy('name')->get(),
        ]);
}
}
