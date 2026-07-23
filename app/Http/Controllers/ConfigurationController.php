<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Configuration;
use Illuminate\Support\Facades\Storage;

class ConfigurationController extends Controller
{
    public function index()
    {
        $config = Configuration::firstOrCreate(['id' => 1]);
        
        return view('configuration.index', compact('config'));
    }
    public function update(Request $request)
    {
        $config = Configuration::firstOrCreate(['id' => 1]);

        $data = $request->validate([
            'app_name'      => 'required|string|max:255',
            'app_url'       => 'nullable|url|max:255',
            'contact_email' => 'nullable|email|max:255',
            'version_app'   => 'nullable|string|max:50',
            'footer_text'   => 'nullable|string|max:255',
            'app_logo'      => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048', // Max 2Mo
        ]);

        // Gestion du logo
        if ($request->hasFile('app_logo')) {
            // On supprime l'ancien logo s'il existe
            if ($config->app_logo) {
                Storage::disk('public')->delete($config->app_logo);
            }
            // On stocke le nouveau logo dans le dossier public/logos
            $data['app_logo'] = $request->file('app_logo')->store('logos', 'public');
        }

        $config->update($data);

        return back()->with('success', 'Configuration mise à jour avec succès.');
    }
}
