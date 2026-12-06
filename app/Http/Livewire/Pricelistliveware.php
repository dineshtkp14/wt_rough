<?php

namespace App\Http\Livewire;

use App\Models\pricelist;
use App\Models\ItemCategory;
use Livewire\Component;
use Livewire\WithPagination;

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

    
  


   public function render(){ 


       $list = pricelist::with('itemCategory')->orderby('id','DESC')->select('*');
       if ($this->categoryFilter !== '') $list->where('category_id', $this->categoryFilter);
       if ($this->uncategorizedOnly) $list->whereNull('category_id');
        $search = trim((string) $this->searchTerm);
        if ($search !== '') {
            $tokens = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY);

            foreach ($tokens as $token) {
                $term = '%' . $token . '%';
                $list->where(function ($query) use ($term) {
                    $query->where('id', 'like', $term)
                        ->orWhere('itemname', 'like', $term)
                        ->orWhere('category', 'like', $term)
                        ->orWhereHas('itemCategory', fn ($category) => $category->where('name', 'like', $term));
                });
            }
        }
         $list =$list->paginate(200);
        

        return view('livewire.pricelistliveware', [
            'pricelist'=>$list,
            'categories'=>ItemCategory::orderBy('name')->get(),
        ]);
}
}
