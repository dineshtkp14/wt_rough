<?php

namespace App\Http\Controllers;

use App\Models\pricelist;
use App\Models\ItemCategory;
use Illuminate\Support\Facades\Validator;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\UnitNormalizer;

class PricelistController extends Controller
{
    public function index()
    {
        if(Auth::check()){
        $breadcrumb= [
            'subtitle'=>'View',
            'title'=>'View Items Price List',
            'link'=>'View Items Price List'
        ];
        
       
         return view('pricelist.list',['breadcrumb'=>$breadcrumb]);

       
    }
    return redirect('/login');
}
    public function create()
    {
        if(Auth::check()){
        $breadcrumb= [
            'subtitle'=>'Add',
            'title'=>'Add Items Price List',
            'link'=>'Add Items Price List'
        ];
        
       
        return view('pricelist.create',['breadcrumb'=>$breadcrumb, 'categories'=>ItemCategory::orderBy('name')->get()]);
    }

    return redirect('/login');
 }
    public function store(Request $req)
   {
    if(Auth::check()){
    $items = $req->input('items', []);
    foreach ($items as $index => $item) {
        if (is_array($item) && array_key_exists('unit', $item)) {
            $items[$index]['unit'] = UnitNormalizer::normalize($item['unit']);
        }
    }
    $req->merge(['items' => $items]);
    $validator=Validator::make($req->all(),[

        'items' => 'required|array|min:1|max:12',
        'items.*.itemname' => 'required|string|max:255',
        'items.*.category_id' => 'nullable|integer|exists:item_categories,id',
        'items.*.unit' => 'required|string|in:PCS,KG,FEET,MTR',
        'items.*.costprice' => 'required|numeric',
        'items.*.saleprice' => 'required|numeric',
        'items.*.wholesaleprice' => 'nullable|numeric',
        'items.*.note' => 'nullable|string',
    ]);

    if($validator->passes()){

        foreach ($req->items as $item) {
            $pricelistobj=new pricelist();
            $pricelistobj->itemname=$item['itemname'];
            $pricelistobj->category_id=$item['category_id'] ?? null;
            $pricelistobj->unit=$item['unit'];
            $pricelistobj->costprice=$item['costprice'];
            $pricelistobj->saleprice=$item['saleprice'];
            $pricelistobj->wholesaleprice=$item['wholesaleprice'] ?? 0;
            $pricelistobj->note=$item['note'] ?? null;
            $pricelistobj->added_by = session('user_email');
            $pricelistobj->save();
        }

        return redirect()->route('pricelists.index')->with('success', count($req->items).' Items Price Added Sucessfully !!');
    }
    else{
        return redirect()->route('pricelists.create')->withErrors($validator)->withInput();

    }

   }
   return redirect('/login');
}
   public function edit($id)
    {
        if(Auth::check()){
        $breadcrumb= [
            'subtitle'=>'Edit',
            'title'=>'Edit Items Price List',
            'link'=>'Edit Items Price List'
        ];
        $priceistdata=pricelist::findOrfail($id);

        return view('pricelist.edit',['pricelistdata'=>$priceistdata,'breadcrumb'=>$breadcrumb, 'categories'=>ItemCategory::orderBy('name')->get()]);
        
    }
    return redirect('/login');
 }
    public function update($id, Request $req)
    {
        if(Auth::check()){
        $req->merge(['unit' => UnitNormalizer::normalize($req->input('unit'))]);
        $validator=Validator::make($req->all(),[

            'itemname'=>'required',
        'category_id'=>'nullable|integer|exists:item_categories,id',
        'unit'=>'required|string|in:PCS,KG,FEET,MTR',
        'costprice'=>'required|numeric', 
        'saleprice'=>'required|numeric', 
        'wholesaleprice'=>'nullable|numeric', 
           
               
        ]);
    
        if($validator->passes()){
    
          
        $pricelistobj= pricelist::find($id);
        $pricelistobj->itemname=$req->itemname;
        $pricelistobj->category_id=$req->category_id;
        $pricelistobj->unit=$req->unit;
        $pricelistobj->costprice=$req->costprice;
        $pricelistobj->saleprice=$req->saleprice;
        $pricelistobj->wholesaleprice=$req->wholesaleprice ?? 0;
        $pricelistobj->note=$req->note;  
        $pricelistobj->added_by = session('user_email');
     
        $pricelistobj->save();

    
            return redirect()->route('pricelists.index')->with('success','Items Price Updated Sucessfully !!');  
        }
        else{
            return redirect()->route('pricelists.edit',$id)->withErrors($validator)->withInput();
    
        }
    
        
    }
    return redirect('/login');
 }
    public function destroy($id){

        $pricelistid=pricelist::findOrFail($id);
        $pricelistid->delete();


          return redirect()->route('pricelists.index')->with('success','Price List ID Deleted sucessfully'); 
        
  
  }

}
