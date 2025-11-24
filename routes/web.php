<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\productcontroller;

// Home Page
Route::get('/', [productcontroller::class, 'index'])->name('product.view');
Route::get('/viewproduct', [productcontroller::class, 'index'])->name('product.view');

// Product List & Create
Route::get('/productview', [productcontroller::class, 'product_manage'])->name('product.list');
Route::get('/products/add', [productcontroller::class, 'product_create'])->name('product.create');
Route::post('/product/add', [productcontroller::class, 'product_save'])->name('product.save');

// NEW: Edit & Update
Route::get('/product/{product_id}/edit', [productcontroller::class, 'product_edit'])->name('product.edit');
Route::put('/product/update/{product_id}', [productcontroller::class, 'product_update'])->name('product.update');

// NEW: Delete
Route::delete('/product/{product_id}/delete', [productcontroller::class, 'product_delete'])->name('product.delete');

// NEW: PDF
Route::get('/products/pdf', [productcontroller::class, 'downloadPDF'])->name('products.pdf');