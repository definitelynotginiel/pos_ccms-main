<?php

namespace App\Http\Controllers;

use App\Models\BirCertificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Support\Str;

class BirCertificateController extends Controller
{
    public function index(){
        $certificate = BirCertificate::latest()->first();

        return Inertia::render('bir/Index', [
            'details' => $certificate,
        ]);
    }

    public function create(){
        return Inertia::render('bir/Create');
    }

    public function store(Request $request){
        $validated = $request->validate([
            'name' => 'required|min:3',
            'image' => 'nullable|image|max:10240',
        ]);

        if($request->hasFile('image')){
            $file =  $request->file('image');
            $filename = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('bir_certificates', $filename, 'public');
            $validated['image_path'] = $path;
        }

        $certificate = BirCertificate::create([
            'transaction_code' => uniqid(),
            'name' => $validated['name'],
            'image_path' => $validated['image_path'] ?? null,
        ]);
        return redirect()->route('bir.index')->with('success', 'Certificate uploaded successfully');
    }

    public function destroy($id){
        $cert = BirCertificate::findOrFail($id);

        if($cert->image_path && Storage::disk('public')->exists($cert->image_path)){
            Storage::disk('public')->delete($cert->image_path);
        }
        $cert->delete();
        return redirect()->route('bir.index')->with('success', 'Certificate deleted successfully');
    }
}
