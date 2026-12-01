<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Subject;
use Illuminate\Http\Request;

/** Maintains the subject list and the Dhaka area list. {type} is "subjects" or "areas". */
class CatalogController extends Controller
{
    private function model(string $type): string
    {
        return $type === 'subjects' ? Subject::class : Area::class;
    }

    public function index(string $type)
    {
        $items = $this->model($type)::withCount(['tutorProfiles', 'requirements'])->orderBy('name')->get();
        return view('admin.catalog', ['type' => $type, 'items' => $items]);
    }

    public function store(Request $request, string $type)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', "unique:$type,name"],
        ]);
        $this->model($type)::create(['name' => trim($data['name'])]);
        ActivityLog::record($request->user()->id, "$type.added", $data['name']);
        return back()->with('ok', 'Added.');
    }

    public function destroy(Request $request, string $type, int $id)
    {
        $item = $this->model($type)::withCount(['tutorProfiles', 'requirements'])->findOrFail($id);

        if ($item->tutor_profiles_count > 0 || $item->requirements_count > 0) {
            return back()->with('error', "\"{$item->name}\" is in use by tutors or posts and cannot be deleted.");
        }
        $item->delete();
        ActivityLog::record($request->user()->id, "$type.deleted", $item->name);
        return back()->with('ok', 'Deleted.');
    }
}
