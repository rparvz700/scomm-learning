<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\TableSearch;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->isMethod('post') && $request->bulk_action_btn === 'update_status') {
            Post::query()->whereIn('id', (array) $request->bulk_ids)->update(['status' => $request->status]);

            return back()->with('success', __a('bulk_action_success'));
        }
        if ($request->isMethod('post') && $request->bulk_action_btn === 'delete') {

            Post::query()->whereIn('id', (array) $request->bulk_ids)->delete();

            return back()->with('success', __a('bulk_action_success'));
        }

        $title = __a('pages');
        $posts = TableSearch::paginate(Post::whereType('page')->orderBy('id', 'desc'), $request, ['title', 'slug'], 20);

        return admin_view('cms.pages', compact('title', 'posts'));
    }

    public function posts(Request $request)
    {
        if ($request->isMethod('post') && $request->bulk_action_btn === 'update_status') {
            Post::query()->whereIn('id', (array) $request->bulk_ids)->update(['status' => $request->status]);

            return back()->with('success', __a('bulk_action_success'));
        }
        if ($request->isMethod('post') && $request->bulk_action_btn === 'delete') {

            Post::query()->whereIn('id', (array) $request->bulk_ids)->delete();

            return back()->with('success', __a('bulk_action_success'));
        }

        $title = __a('posts');
        $posts = TableSearch::paginate(Post::whereType('post')->orderBy('id', 'desc'), $request, ['title', 'slug'], 20);

        return admin_view('cms.posts', compact('title', 'posts'));
    }

    public function createPost()
    {
        $title = __a('create_new_post');

        return admin_view('cms.post_create', compact('title'));
    }

    /**
     * @return RedirectResponse|Redirector
     *
     * @throws ValidationException
     */
    public function storePost(Request $request)
    {

        $user = Auth::user();
        $rules = [
            'title' => 'required|max:220',
            'post_content' => 'required',
        ];
        $this->validate($request, $rules);

        $slug = unique_slug($request->title, 'Post');
        $data = [
            'user_id' => $user->id,
            'title' => clean_text($request->title),
            'slug' => $slug,
            'post_content' => clean_html($request->post_content),
            'type' => 'post',
            'status' => '1',
            'feature_image' => $request->feature_image,
        ];

        Post::create($data);

        return redirect(route('posts'))->with('success', __a('post_has_been_created'));
    }

    public function editPost($id)
    {
        $title = __a('edit_post');
        $post = Post::whereType('post')->findOrFail($id);

        return admin_view('cms.edit_post', compact('title', 'post'));
    }

    public function updatePost(Request $request, $id)
    {

        $rules = [
            'title' => 'required|max:220',
            'post_content' => 'required',
        ];
        $this->validate($request, $rules);
        $page = Post::findOrFail($id);

        $data = [
            'title' => clean_text($request->title),
            'post_content' => clean_html($request->post_content),
            'feature_image' => $request->feature_image,
        ];

        $page->update($data);

        return redirect()->back()->with('success', __a('post_has_been_updated'));
    }

    /**
     * @return Factory|View|ViewContract
     */
    public function create()
    {
        $title = __a('pages');

        return admin_view('cms.page_create', compact('title'));
    }

    /**
     * @return RedirectResponse|Redirector
     *
     * @throws ValidationException
     */
    public function store(Request $request)
    {

        $user = Auth::user();
        $rules = [
            'title' => 'required|max:220',
            'post_content' => 'required',
        ];
        $this->validate($request, $rules);

        $slug = unique_slug($request->title, 'Post');
        $data = [
            'user_id' => $user->id,
            'title' => clean_text($request->title),
            'slug' => $slug,
            'post_content' => clean_html($request->post_content),
            'type' => 'page',
            'status' => 1,
        ];

        Post::create($data);

        return redirect(route('pages'))->with('success', __a('page_has_been_created'));
    }

    /**
     * @param  $slug
     * @return Factory|View|ViewContract
     */
    public function edit($id)
    {
        $title = __a('edit_page');
        $post = Post::whereType('page')->findOrFail($id);

        return admin_view('cms.edit_page', compact('title', 'post'));
    }

    public function updatePage(Request $request, $id)
    {

        $rules = [
            'title' => 'required|max:220',
            'post_content' => 'required',
        ];
        $this->validate($request, $rules);
        $page = Post::findOrFail($id);

        $data = [
            'title' => clean_text($request->title),
            'post_content' => clean_html($request->post_content),
        ];

        $page->update($data);

        return redirect()->back()->with('success', __a('page_has_been_updated'));
    }

    public function blog()
    {
        $title = __t('blog');
        $posts = Post::post()->publish()->paginate(20);

        return view(theme('blog'), compact('title', 'posts'));
    }

    public function postSingle($slug)
    {
        $post = Post::whereSlug($slug)->first();
        if (! $post) {
            abort(404);
        }
        $title = $post->title;

        if ($post->type === 'post') {
            return view(theme('single_post'), compact('title', 'post'));
        }

        return view(theme('single_page'), compact('title', 'post'));
    }

    public function postProxy($id = null)
    {
        $post = Post::where('id', $id)->orWhere('slug', $id)->first();
        if (! $post) {
            abort(404);
        }

        return redirect(route('post', $post->slug));
    }
}
