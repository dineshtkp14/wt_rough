<?php

namespace App\Http\Controllers;

use App\Models\item;
use App\Models\pricelist;
use Illuminate\Http\Request;

class ItemsSearchAPI extends Controller
{
    public function index(Request $req)
    {
        $items=null;
        //old data

        // $items = Item::where('itemsname', 'LIKE', '%'.$req->name.'%')
        // ->orWhere('id', 'LIKE', '%'.$req->name.'%')
        // ->where('quantity', '>', 0)
        // ->get();


//also you van check all and limited for itemsales and creditnotes
        $quantity_case = $req->input('quantity');

        $search = trim((string) $req->name);
        $normalizedSearch = preg_replace('/[^\pL\pN.]+/u', ' ', mb_strtolower($search));
        $terms = collect(preg_split('/\s+/', trim($normalizedSearch), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($term) => trim($term, '.'))
            ->filter(fn ($term) => $term !== '')
            ->unique()
            ->values();

        $matchesAllTerms = function ($query) use ($terms) {
            foreach ($terms as $term) {
                $query->where(function ($part) use ($term) {
                    $part->whereRaw('LOWER(itemsname) LIKE ?', ['%' . $term . '%'])
                        ->orWhere('id', 'LIKE', '%' . $term . '%');
                });
            }
        };

        $priceListOnly = $req->boolean('price_list_only');

        if ($quantity_case == 'all' && !$priceListOnly) {
            $items = Item::where($matchesAllTerms)->get();
        } elseif (!$priceListOnly) {
            $items = Item::where($matchesAllTerms)
                        ->where('quantity', '>', 0)
                        ->get();
        } else {
            $items = collect();
        }

        $priceListByName = pricelist::query()->with('itemCategory')
            ->whereIn('itemname', $items->pluck('itemsname')->filter()->unique()->values())
            ->latest('id')
            ->get()
            ->unique('itemname')
            ->keyBy('itemname');

        $items->transform(function ($item) use ($priceListByName) {
            $priceList = $priceListByName->get($item->itemsname);

            $item->source_type = 'stock';
            $item->price_list_id = $priceList?->id;
            $item->list_price = $priceList ? (float) $priceList->saleprice : null;
            $item->price_list_saleprice = $priceList ? (float) $priceList->saleprice : null;
            $item->price_list_wholesaleprice = $priceList ? (float) $priceList->wholesaleprice : null;
            $item->category_id = $priceList?->category_id;
            $item->category_name = $priceList?->itemCategory?->name ?? $priceList?->category;

            return $item;
        });

        $priceListItems = pricelist::query()->with('itemCategory')
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $query->whereRaw('LOWER(itemname) LIKE ?', ['%' . $term . '%']);
                }
            })
            ->latest('id')
            ->get()
            ->unique(fn ($priceList) => strtolower(trim($priceList->itemname)) . '|' . ($priceList->category_id ?? 0) . '|' . strtolower(trim((string) $priceList->unit)))
            ->map(function ($priceList) {
                return [
                    'id' => 'price-list-'.$priceList->id,
                    'source_type' => 'price_list',
                    'price_list_id' => $priceList->id,
                    'itemsname' => $priceList->itemname,
                    'quantity' => '-',
                    'unit' => $priceList->unit ?: '',
                    'mrp' => (float) $priceList->saleprice,
                    'list_price' => (float) $priceList->saleprice,
                    'price_list_saleprice' => (float) $priceList->saleprice,
                    'price_list_wholesaleprice' => (float) $priceList->wholesaleprice,
                    'category_id' => $priceList->category_id,
                    'category_name' => $priceList->itemCategory?->name ?? $priceList->category,
                    'note' => $priceList->note,
                ];
            })
            ->values();

        $items = $items->concat($priceListItems)->values();
        
        
        return response()->json($items);
        
        
        

         
       
 


        
        
        

      



    }

}
