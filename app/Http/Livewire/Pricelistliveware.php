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
        if(!empty($this->searchTerm)){

            $list->orWhere('id','like',"%".$this->searchTerm."%");
            $list->where(function ($query) {
                $query->where('itemname','like',"%".$this->searchTerm."%")
                    ->orWhere('category','like',"%".$this->searchTerm."%");
            });

            
        }
         $list =$list->paginate(200);
        

        return view('livewire.pricelistliveware', [
            'pricelist'=>$list,
            'categories'=>ItemCategory::orderBy('name')->get(),
        ]);
}
}
