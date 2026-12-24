<?php

namespace App\Http\Controllers;

use App\Models\ItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ItemCategoryController extends Controller
{
    public function index()
    {
        return view('item-categories.index', ['categories' => ItemCategory::withCount(['priceItems', 'vatStocks'])->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['categories' => 'required|array|min:1|max:100', 'categories.*' => 'required|string|max:100']);
        $added = 0;
        foreach ($data['categories'] as $name) {
            $name = trim($name);
            if ($name !== '' && !ItemCategory::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                ItemCategory::create(['name' => $name]);
                $added++;
            }
        }
        return back()->with('success', $added . ' category(ies) added. Duplicate names were skipped.');
    }

    public function update(Request $request, ItemCategory $category)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $name = trim($data['name']);
        Validator::make(['name' => $name], ['name' => function ($attribute, $value, $fail) use ($category) {
            if (ItemCategory::whereRaw('LOWER(name) = ?', [strtolower($value)])->where('id', '<>', $category->id)->exists()) $fail('This category already exists.');
        }])->validate();
        $category->update(['name' => $name]);
        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(ItemCategory $category)
    {
        if ($category->priceItems()->exists() || $category->vatStocks()->exists()) return back()->with('error', 'This category is linked to products or VAT stock and cannot be deleted.');
        $category->delete();
        return back()->with('success', 'Category deleted successfully.');
    }
}
