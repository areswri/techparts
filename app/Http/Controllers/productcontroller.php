<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage; // Needed for deleting images [cite: 1752]
use Barryvdh\DomPDF\Facade\Pdf;         // Needed for PDF [cite: 1926]

class productcontroller extends Controller
{
    // 1. HOME PAGE (Updated with Search) [cite: 1779-1789]
    public function index(Request $request){
        $search = $request->input('search');
        $products = product::query()
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('cat', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->get();
        return view('home', compact('products', 'search'));
    }

    // 2. PRODUCT LIST (Updated with Search) [cite: 1526-1535]
    public function product_manage(Request $request){
        $search = $request->input('search'); // get the search query
        $products = product::query()
            ->when($search, function ($query, $search) {
                 return $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->get();
        return view('products', compact('products', 'search'));
    }

    // 3. CREATE FORM (Same as Lab 6)
    public function product_create(){
        $newProductId = $this->generateproductid();
        return view('add_product', compact('newProductId'));
    }

    // 4. SAVE PRODUCT (Same as Lab 6)
    public function product_save(Request $request) {
        $request->validate([
            'product_id'=>'required|string|max:15',
            'name'=>'required|string|max:255',
            'cat'=>'required|string|max:255',
            'qty'=>'required|integer|min:0',
            'price'=>'required|numeric|min:0',
            'picture_id'=>'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if($request->hasFile('picture_id')){
            $file = $request->file('picture_id');
            $fileName = time().'.'.Str::random(10).'.'.$file->getClientOriginalExtension();
            $filePath = 'product_image/'.$fileName;
            $file->storeAs('product_image', $fileName, 'public');

            product::create([
                'product_id'=>$request->product_id,
                'name'=>$request->name,
                'cat'=>$request->cat,
                'qty'=>$request->qty,
                'price'=>$request->price,
                'picture_id'=>$fileName, 
            ]);
            return redirect()->route('product.create')->with('success', 'product added successfuly');
        }
    }

    // 5. EDIT FORM [cite: 1617-1620]
    public function product_edit($product_id){
        $product = product::where('product_id', $product_id)->firstOrFail();
        return view('edit_product', compact('product'));
    }

    // 6. UPDATE LOGIC [cite: 1709-1735]
    public function product_update(Request $request, $product_id){
        $product = product::where('product_id', $product_id)->firstOrFail();
        
        $request->validate([
            'name' => 'required|string|max:255',
            'cat' => 'required|string|max:255',
            'qty' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'picture' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('picture')) {
            // Delete old image
            if ($product->picture_id && Storage::disk('public')->exists('product_image/'.$product->picture_id)) {
                Storage::disk('public')->delete('product_image/'.$product->picture_id);
            }
            
            // Save new image
            $file = $request->file('picture');
            $fileName = time().'_'.Str::random(10).'.'.$file->getClientOriginalExtension();
            $file->storeAs('product_image', $fileName, 'public');
            
            // Update database path
            $product->picture_id = $fileName; 
        }

        $product->update([
            'name' => $request->name,
            'cat' => $request->cat,
            'qty' => $request->qty,
            'price' => $request->price,
            // Note: picture_id is automatically saved above if a new file exists
        ]);

        return redirect()->route('product.list')->with('success', 'Product updated successfully!');
    }

    // 7. DELETE LOGIC [cite: 1750-1756]
    public function product_delete($product_id) {
        $product = product::where('product_id', $product_id)->firstOrFail();
        
        if ($product->picture_id && Storage::disk('public')->exists('product_image/'.$product->picture_id)) {
            Storage::disk('public')->delete('product_image/'.$product->picture_id);
        }
        
        $product->delete();
        return redirect()->route('product.list')->with('success', 'Product deleted successfully!');
    }

    // 8. DOWNLOAD PDF [cite: 1948-1953]
    public function downloadPDF(){
        $products = product::all();
        $pdf = Pdf::loadView('pdf', compact('products'))->setPaper('letter', 'portrait');
        return $pdf->download('Product_List.pdf');
    }

    // PRIVATE: Generate ID (Same as Lab 6)
    private function generateproductid() {
        $latestProduct = product::orderBy('created_at', 'desc')->first();
        if(!$latestProduct) { return 'PROD001'; }
        $latestNumber = intval(substr($latestProduct->product_id, 4));
        $nextIdNumber = $latestNumber + 1;
        return 'PROD' . str_pad($nextIdNumber, 3, '0', STR_PAD_LEFT);
    }
}