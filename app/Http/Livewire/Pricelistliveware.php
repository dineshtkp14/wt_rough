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

    public function updatedCategoryFilter()
    {
        $this->resetPage();
    }

    
  


   public function render(){ 


       $list = pricelist::with('itemCategory')->orderby('id','DESC')->select('*');
       if ($this->categoryFilter !== '') $list->where('category_id', $this->categoryFilter);
        if(!empty($this->searchTerm)){

            $list->orWhere('id','like',"%".$this->searchTerm."%");
            $list->where(function ($query) {
                $query->where('itemname','like',"%".$this->searchTerm."%")
                    ->orWhere('category','like',"%".$this->searchTerm."%");
            });

            
        }
        $list =$list->paginate(50);
        

        return view('livewire.pricelistliveware', [
            'pricelist'=>$list,
            'categories'=>ItemCategory::orderBy('name')->get(),
        ]);
}
}
