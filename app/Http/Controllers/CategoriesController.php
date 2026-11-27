<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CategoriesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data['title'] = __a('category');
        $data['categories'] = Category::whereStep(0)->with('sub_categories', 'sub_categories.sub_categories')->orderBy('category_name', 'asc')->paginate(100);

        return admin_view('categories.categories', $data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data['title'] = __a('category');
        $data['sub_title'] = __a('category_create');
        $data['categories'] = Category::whereStep(0)->with('sub_categories')->orderBy('category_name', 'asc')->get();

        return admin_view('categories.category_add', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $user_id = Auth::user()->id;
        $this->validate($request, [
            'category_name' => ['required', 'string', 'max:191'],
            'parent' => ['nullable', 'integer', 'exists:categories,id'],
            'icon_class' => ['nullable', 'regex:/^[a-z0-9 \-]{0,60}$/i'],
            'status' => ['nullable', 'in:0,1'],
        ]);

        $slug = unique_slug(clean_text($request->category_name), 'Category');

        $data = [
            'user_id' => $user_id,
            'category_name' => clean_text($request->category_name),
            'slug' => $slug,
            'category_id' => clean_html($request->parent),
            'icon_class' => clean_text($request->icon_class),
            'thumbnail_id' => clean_html($request->thumbnail_id),
            'status' => clean_html($request->status),
            'step' => 0,
        ];

        if ($request->parent) {
            $data['step'] = 1;
            $parent = Category::find($request->parent);
            if ($parent && $parent->category_id) {
                $data['step'] = 2;
            }
        }

        $is_create = Category::create($data);

        return back()->with('success', __a('category_created'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     */
    public function edit($id)
    {
        $category = Category::find($id);

        $data['title'] = __a('category_edit');
        $data['category'] = $category;
        $data['categories'] = Category::whereStep(0)->with('sub_categories')->orderBy('category_name', 'asc')->where('id', '!=', $id)->get();

        if (! $category) {
            abort(404);
        }

        return admin_view('categories.category_edit', $data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     */
    public function update(Request $request, $id)
    {

        $category = Category::find($id);
        if (! $category) {
            return back()->with('error', trans('admin.category_not_found'));
        }

        $this->validate($request, [
            'category_name' => ['required', 'string', 'max:191'],
            'parent' => ['nullable', 'integer', 'exists:categories,id', 'not_in:'.$id],
            'icon_class' => ['nullable', 'regex:/^[a-z0-9 \-]{0,60}$/i'],
            'status' => ['nullable', 'in:0,1'],
        ]);

        $data = [
            'category_name' => clean_text($request->category_name),
            'category_id' => $request->parent,
            'icon_class' => $request->icon_class,
            'thumbnail_id' => $request->thumbnail_id,
            'step' => 0,
            'status' => $request->status,
        ];

        if ($request->parent) {
            $data['step'] = 1;
            $parent = Category::find($request->parent);
            if ($parent && $parent->category_id) {
                $data['step'] = 2;
            }
        }
        $category->update($data);

        return back()->with('success', trans('admin.category_updated'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {

        if (count((array) $request->categories)) {
            Category::whereIn('id', $request->categories)->get()->each->delete();

            return ['success' => true];
        }

        return ['success' => false];
    }

    public function getTopicOptions(Request $request)
    {
        $topics = Category::whereCategoryId($request->category_id)->get();

        $options_html = "<option value=''>".__t('select_topic').'</option>';
        foreach ($topics as $topic) {
            $options_html .= "<option value='{$topic->id}'>{$topic->category_name}</option>";
        }

        return ['success' => 1, 'options_html' => $options_html];
    }

    /**
     * @return Factory|View|RedirectResponse
     *
     * Show categories view
     */
    public function show($slug)
    {
        $category = Category::whereSlug($slug)->orWhere('id', $slug)->first();
        if (! $category) {
            abort(404);
        }

        // The redesigned catalogue has the topic filter built in: old topic links land on it.
        if (config('lms.theme') === 'summit') {
            return redirect()->route('courses', ['category' => $category->id]);
        }

        $title = $category->category_name;

        return view(theme('single-category'), compact('title', 'category'));
    }

    public function home()
    {
        if (config('lms.theme') === 'summit') {
            return redirect()->route('courses');
        }

        $title = __t('topics');

        return view(theme('categories'), compact('title'));
    }
}
