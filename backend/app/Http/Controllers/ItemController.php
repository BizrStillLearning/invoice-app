<?php
namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($request->user()->items()->latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $item = $request->user()->items()->create($validated);
        return response()->json($item, 201);
    }

    public function destroy(Request $request, $id)
    {
        $request->user()->items()->findOrFail($id)->delete();
        return response()->json(['message' => 'Item dihapus']);
    }
}

