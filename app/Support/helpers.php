<?php

/**
 * Global helper functions (autoloaded through composer.json "files").
 *
 * Kept deliberately small: anything that is more than a thin view/option helper should
 * live in a class under App\Support or App\Services.
 */

use App\Models\Complete;
use App\Models\Content;
use App\Models\Country;
use App\Models\Media;
use App\Models\Post;
use App\Models\QuestionBank;
use App\Models\Review;
use App\Models\User;
use App\Services\LearningRecorder;
use App\Support\Options;
use Carbon\Carbon;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Site options
|--------------------------------------------------------------------------
*/

if (! function_exists('get_option')) {
    function get_option(?string $key = '', mixed $default = null): mixed
    {
        return Options::get($key, $default);
    }
}

if (! function_exists('update_option')) {
    function update_option(string $key, mixed $value): void
    {
        Options::set($key, $value);
    }
}

if (! function_exists('delete_option')) {
    function delete_option(string $key): void
    {
        Options::forget($key);
    }
}

/*
|--------------------------------------------------------------------------
| Translations, theme and media disk
|--------------------------------------------------------------------------
*/

if (! function_exists('__t')) {
    /** Front-end string from resources/lang/theme/{locale}.php; falls back to the key. */
    function __t(?string $key = null): ?string
    {
        static $strings = null;

        if ($strings === null) {
            $file = resource_path('lang/theme/'.app()->getLocale().'.php');
            $strings = is_file($file) ? (array) include $file : [];
        }

        return ($key !== null && ! empty($strings[$key])) ? $strings[$key] : $key;
    }
}

if (! function_exists('__a')) {
    /** Admin panel string from resources/lang/{locale}/admin.php. */
    function __a(?string $key = null): mixed
    {
        return $key ? __("admin.{$key}") : $key;
    }
}

if (! function_exists('get_theme')) {
    function get_theme(): object
    {
        $slug = config('lms.theme');

        return (object) [
            'slug' => $slug,
            'view' => "themes.{$slug}.",
            'url' => asset("themes/{$slug}"),
        ];
    }
}

if (! function_exists('theme')) {
    /**
     * View name inside the active theme, e.g. theme('course') => themes.summit.course.
     * While the new theme is being built, any page it does not have yet falls back to the
     * fallback theme (edugator), so switching LMS_THEME never produces a missing-view error.
     */
    function theme(?string $view = null): string
    {
        static $resolved = [];

        $view = (string) $view;
        $primary = get_theme()->view.$view;

        if ($view === '') {
            return $primary;
        }

        return $resolved[$primary] ??= view()->exists($primary)
            ? $primary
            : 'themes.'.config('lms.fallback_theme').'.'.$view;
    }
}

if (! function_exists('theme_asset')) {
    /** URL of a static theme file (css/js/images); falls back to the fallback theme when the active one lacks it. */
    function theme_asset(string $path = ''): string
    {
        return theme_url('assets/'.$path);
    }
}

if (! function_exists('theme_url')) {
    function theme_url(string $path = ''): string
    {
        $active = config('lms.theme');
        $fallback = config('lms.fallback_theme');

        $slug = ($active !== $fallback && ! is_file(public_path("themes/{$active}/{$path}")) && is_file(public_path("themes/{$fallback}/{$path}")))
            ? $fallback
            : $active;

        return asset("themes/{$slug}/{$path}");
    }
}

if (! function_exists('vite_ready')) {
    /** True when the front-end bundle has been built (or the dev server runs), so layouts never crash without it. */
    function vite_ready(): bool
    {
        return is_file(public_path('build/manifest.json')) || is_file(public_path('hot'));
    }
}
if (! function_exists('view_template_part')) {
    /** Render a theme partial to a string (used by the ajax endpoints). */
    function view_template_part(?string $view = null, array $data = [], array $mergeData = []): string
    {
        return view(theme($view), $data, $mergeData)->render();
    }
}

if (! function_exists('current_disk')) {
    /** Filesystem disk holding uploaded media (public/uploads by default). */
    function current_disk(): Filesystem
    {
        return Storage::disk(config('lms.media_disk'));
    }
}

if (! function_exists('pageJsonData')) {
    /** Data exposed to the theme JavaScript as window.pageData. */
    function pageJsonData(): array
    {
        $home = route('home');
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if ($name && ! str_starts_with($name, 'admin') && ! str_starts_with($name, 'generated::') && ! str_starts_with($name, 'storage.')) {
                $routes[$name] = $home.'/'.$route->uri;
            }
        }

        return [
            'home_url' => $home,
            'asset_url' => asset('assets'),
            'csrf_token' => csrf_token(),
            'is_logged_in' => auth()->check(),
            'dashboard' => route('dashboard'),
            'cookie_html' => get_option('cookie_alert.enable') ? cookie_message_html() : '',
            'routes' => $routes,
        ];
    }
}

if (! function_exists('clean_html')) {
    /**
     * Sanitise user supplied rich text (course descriptions, reviews, discussions ...).
     * Uses HTMLPurifier (config/purifier.php), which strips scripts, event handlers and
     * unsafe URLs - unlike the old strip_tags based version.
     */
    function clean_html(?string $text = null): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        return clean($text);
    }
}

/*
|--------------------------------------------------------------------------
| Media URLs
|--------------------------------------------------------------------------
| Uploaded files live on the "media" disk (public/uploads). Images are stored in
| uploads/images/{size}/ in every size configured in config/media.php.
*/

if (! function_exists('media_image_uri')) {
    /** URLs of every size of an image: media_image_uri($media)->thumbnail, ->image_sm, ->full ... */
    function media_image_uri(mixed $media = null): object
    {
        $placeholder = asset('uploads/placeholder-image.png');
        $sizes = array_fill_keys(array_merge(array_keys(config('media.size')), ['original', 'full']), $placeholder);

        if ($media && ! $media instanceof Media) {
            $media = Media::find($media);
        }

        if ($media) {
            foreach ($sizes as $size => $unused) {
                $folder = in_array($size, ['original', 'full'], true) ? '' : $size.'/';
                $sizes[$size] = asset("uploads/images/{$folder}".$media->slug_ext);
            }
        }

        return (object) $sizes;
    }
}

if (! function_exists('media_file_uri')) {
    /** URL of the original uploaded file (or null). */
    function media_file_uri(mixed $media = null): ?string
    {
        if ($media && ! $media instanceof Media) {
            $media = Media::find($media);
        }

        if (! $media) {
            return null;
        }

        if (str_starts_with((string) $media->mime_type, 'image')) {
            return asset('uploads/images/'.$media->slug_ext);
        }

        // Everything else is private: a short-lived URL signed for the signed-in user.
        return URL::temporarySignedRoute('media_stream', now()->addHours(4), [
            'media' => $media->id,
            'user' => auth()->id() ?? 0,
        ]);
    }
}

/**
 * @param  string  $title
 * @param  $model
 * @return string
 */
if (! function_exists('unique_slug')) {
    /** Unique slug for a model in App\Models (Course, Content, Media ...), ignoring row $skip_id. */
    function unique_slug(string $title = '', string $model = 'Course', int $skip_id = 0): string
    {
        $slug = Str::slug($title);

        if ($slug === '') {
            // Non latin titles: keep the characters, just normalise separators.
            $slug = preg_replace('/[\s_]+/u', '-', preg_replace('#[/.\s-]+#u', ' ', mb_strtolower($title)));
            $slug = trim($slug, '-') ?: 'item';
        }

        $class = 'App\\Models\\'.$model;
        $candidate = $slug;
        $i = 0;

        while ($class::query()->where('slug', $candidate)->when($skip_id, fn ($q) => $q->where('id', '!=', $skip_id))->exists()) {
            $candidate = $slug.'-'.(++$i);
        }

        return $candidate;
    }
}

function next_curriculum_item_id($course_id)
{
    $order_number = (int) DB::table('contents')->where('course_id', $course_id)->max('sort_order');

    return $order_number + 1;
}

/**
 * @param  $media_id
 * @param  bool  $echo
 * @return string
 */
if (! function_exists('media_image_uri_attr')) {
    function media_image_uri_attr($media, $echo = false)
    {
        $get_all_size = media_image_uri($media);

        $attr = '';
        if (! empty($get_all_size)) {
            foreach ($get_all_size as $size => $uri) {
                $attr .= " data-image-size-{$size}={$uri} ";
            }
        }

        if ($echo) {
            echo $attr;
        } else {
            return $attr;
        }
    }
}

if (! function_exists('image_upload_form')) {

    /**
     * @param  string  $input_name
     * @param  string  $current_image_id
     * @param  array  $preferable_size
     */
    function image_upload_form($input_name = 'image_id', $current_image_id = '', $preferable_size = [])
    {
        if (! $input_name) {
            $input_name = 'image_id';
        }
        ?>
        <div class="image-wrap">
            <a href="javascript:;" data-toggle="filemanager">
                <?php
                $img_src = '';
        if ($current_image_id) {
            $img_src = media_image_uri($current_image_id)->thumbnail;
        } else {
            $img_src = asset('uploads/placeholder-image.png');
        }
        ?>
                <img src="<?php echo $img_src; ?>" alt="" class="img-thumbnail" />
            </a>
            <input type="hidden" name="<?php echo $input_name; ?>" class="image-input" value="<?php echo $current_image_id; ?>">

            <?php
            if (count($preferable_size)) {
                $width = Arr::get($preferable_size, 0);
                $height = Arr::get($preferable_size, 1);
                $text = __t('preferable_size').": w-{$width}px X h-{$height}px";
                echo "<p class='img_preferable_size_info my-2 text-info'> {$text} </p>";
            }
        ?>

        </div>
        <?php
    }
}

if (! function_exists('media_upload_form')) {

    /**
     * @param  string  $input_name
     * @param  string  $btn_text
     * @param  string  $current_media_id
     */
    function media_upload_form($input_name = 'media_id', $btn_text = 'Upload Media', $btn_class = null, $current_media_id = '')
    {
        if (! $input_name) {
            $input_name = 'media_id';
        }
        $btn_class = $btn_class ? $btn_class : 'btn btn-primary';
        ?>
        <div class="image-wrap media-btn-wrap">
            <div class="saved-media-id">
                <?php if ($current_media_id) {
                    echo "<p class='text-info'>Uploaded ID: <strong>{$current_media_id}</strong></p>";
                } ?>
            </div>
            <a href="javascript:;" class="<?php echo $btn_class; ?>" data-toggle="filemanager">
                <?php echo $btn_text; ?>
            </a>
            <input type="hidden" name="<?php echo $input_name; ?>" class="image-input" value="<?php echo $current_media_id; ?>">
        </div>
        <?php
    }
}

/**
 * @param  instance  $course_instance
 */
function course_url($course_instance)
{
    return route('course', $course_instance->slug);
}

if (! function_exists('date_time_format')) {
    function date_time_format()
    {
        return get_option('date_format').' '.get_option('time_format');
    }
}

/**
 * Form Helper
 */

/**
 * @param  $checked
 * @param  bool  $current
 * @param  bool  $echo
 * @return string
 */
if (! function_exists('checked')) {
    function checked($checked, $current = true, $echo = true)
    {
        return __checked_selected_helper($checked, $current, $echo, 'checked');
    }
}
/**
 * @param  $selected
 * @param  bool  $current
 * @param  bool  $echo
 * @return string
 */
if (! function_exists('selected')) {
    function selected($selected, $current = true, $echo = true)
    {
        return __checked_selected_helper($selected, $current, $echo, 'selected');
    }
}

/**
 * @param  $helper
 * @param  $current
 * @param  $echo
 * @param  $type
 * @return string
 */
if (! function_exists('__checked_selected_helper')) {
    function __checked_selected_helper($helper, $current, $echo, $type)
    {
        if ((string) $helper === (string) $current) {
            $result = " $type='$type'";
        } else {
            $result = '';
        }

        if ($echo) {
            echo $result;
        }

        return $result;
    }
}
/**
 * End Form Helper
 */
if (! function_exists('icon_classes')) {
    function icon_classes()
    {
        $pattern = '/\.(la-(?:\w+(?:-)?)+):before\s+{\s*content:\s*"\\\\(.+)";\s+}/';
        $subject = file_get_contents(public_path('assets/css/line-awesome.css'));
        preg_match_all($pattern, $subject, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $icons[$match[1]] = $match[2];
        }
        ksort($icons);

        return $icons;
    }
}

/**
 * @param  int  $level
 * @return array|mixed
 *
 * Course levels
 */
function course_levels($level = null)
{
    $levels = [
        1 => __t('beginner'),
        2 => __t('intermediate'),
        3 => __t('expert'),
        0 => __t('all_level'),
        4 => __t('all_leader'),
    ];

    if ($level !== null) {
        $level = (int) $level;

        return Arr::get($levels, $level);
    }

    return $levels;
}

function seconds_to_time_format($seconds = 0)
{
    if (! $seconds) {
        return '00:00';
    }

    $hours = floor($seconds / 3600);
    $mins = floor(($seconds - $hours * 3600) / 60);
    $s = $seconds - ($hours * 3600 + $mins * 60);

    $mins = ($mins < 10 ? '0'.$mins : ''.$mins);
    $s = ($s < 10 ? '0'.$s : ''.$s);

    $time = ($hours > 0 ? $hours.':' : '').$mins.':'.$s;

    return $time;
}

if (! function_exists('complete_content')) {
    /**
     * Mark a lecture / assignment / quiz as completed by a user ($scope = 'delete' undoes it).
     * Progress percentages are always derived from these rows (Course::completed_percent).
     */
    function complete_content($content, $user, $scope = 'complete')
    {
        $content = $content instanceof Content ? $content : Content::find($content);
        $user = $user instanceof User ? $user : User::find($user);

        if (! $content || ! $user) {
            return false;
        }

        $existing = Complete::whereContentId($content->id)->whereUserId($user->id)->first();

        if ($scope === 'delete') {
            $existing?->delete();
            app(LearningRecorder::class)->refreshCourse($user, $content->course_id);

            return true;
        }

        if (! $existing) {
            Complete::create([
                'user_id' => $user->id,
                'course_id' => $content->course_id,
                'content_id' => $content->id,
                'completed_at' => Carbon::now(),
            ]);
        }

        app(LearningRecorder::class)->refreshCourse($user, $content->course_id);

        return true;
    }
}
/**
 * @param  string  $name
 * @param  string  $label
 * @param  string  $old_value
 */
function switch_field($name = '', $label = '', $old_value = '')
{
    $field_html = "<div class='switch-button-wrapper d-flex pt-2'>
        <label class='switch mr-2'>
            <input type='checkbox' value='1' id='{$name}' name='{$name}' ".checked(1, $old_value, false)." />
            <span class='slider round'></span>
        </label>
        <label for='{$name}' style='margin-left: 35px;' >{$label}</label>
    </div>";
    ?>
    <?php
    return $field_html;
}

/**
 * @param  $course
 * @return string
 *
 * Course Card, this will be use to all place where required to show the cards.
 */
if (! function_exists('course_card')) {
    function course_card($course, $grid_class = null)
    {
        return view_template_part('template-part.course-loop', compact('course', 'grid_class'));
    }
}

if (! function_exists('countries')) {
    function countries($country_id = null)
    {
        if (! $country_id) {
            return Country::query()->orderBy('name', 'ASC')->get();
        }

        return Country::find($country_id);
    }
}

if (! function_exists('question_banks')) {
    function question_banks($quiz_id = null)
    {
        if ($quiz_id) {
            $question_banks = QuestionBank::query()->where('quiz_id', $quiz_id)->orderBy('id', 'ASC')->get();

            return $question_banks;
        }

        // return \App\Models\QuestionBank::find($quiz_id);
    }
}

/**
 * @param  float  $current_rating
 * @param  bool  $echo
 * @return string
 *
 *
 * Generate Star Rating...
 */
if (! function_exists('star_rating_field')) {
    function star_rating_field($current_rating = 0.00, $echo = false)
    {
        $output = '<div class="review-write-star-wrap mb-3">';
        $output .= star_rating_generator($current_rating);
        $output .= "<input type='hidden' name='rating_value' value='{$current_rating}'>";
        $output .= '</div>';

        if ($echo) {
            echo $output;
        }

        return $output;
    }
}

if (! function_exists('star_rating_generator')) {
    function star_rating_generator($current_rating = 0.00)
    {
        $output = '<div class="generated-star-rating-wrap">';

        for ($i = 1; $i <= 5; $i++) {
            $intRating = (int) $current_rating;

            if ($intRating >= $i) {
                $output .= '<i class="la la-star" data-rating-value="'.$i.'"></i>';
            } else {
                $fraction = 1 - ($i - $current_rating);
                if ($fraction > 0.69) {
                    $output .= '<i class="la la-star" data-rating-value="'.$i.'"></i>';
                } elseif ($fraction > 0.39) {
                    $output .= '<i class="la la-star-half-alt" data-rating-value="'.$i.'"></i>';
                } else {
                    $output .= '<i class="la la-star-o" data-rating-value="'.$i.'"></i>';
                }
            }
        }
        $output .= '</div>';

        return $output;
    }
}

if (! function_exists('has_review')) {
    function has_review($user_id = null, $course_id = null)
    {
        return Review::whereUserId($user_id)->whereCourseId($course_id)->first();
    }
}

/**
 * @param  string  $title
 * @param  string  $desc
 * @param  string  $class
 * @return string
 *
 * return no data found predefined template
 */
if (! function_exists('no_data')) {
    function no_data($title = '', $desc = '', $class = null)
    {
        $title = $title ? $title : __t('nothing_here');
        $desc = $desc ? $desc : __t('nothing_here_desc');
        $class = $class ? $class : 'my-4 pb-4';
        $no_data_img = asset('assets/images/no-data.png');

        $output = " <div class='no-data-screen-wrap text-center {$class} '>
            <img src='{$no_data_img}' style='max-height: 250px; width: auto' />
            <h3 class='no-data-title'>{$title}</h3>
            <h5 class='no-data-subtitle'>{$desc}</h5>
        </div>";

        return $output;
    }
}

if (! function_exists('question_types')) {
    function question_types($type = null)
    {
        $types = [
            'radio' => __t('single_choice'),
            'checkbox' => __t('multiple_choice'),
            'text' => __t('single_line_text'),
            'textarea' => __t('multi_line_text'),
        ];

        if ($type) {
            return Arr::get($types, $type);
        }

        return $types;
    }
}
/**
 * @param  $value
 * @param  array  $protocols
 * @param  array  $attributes
 * @return string|string[]|null
 *
 * Turning link from string to actual clickable link
 */
if (! function_exists('linkify')) {
    function linkify($value, $protocols = ['http', 'mail'], array $attributes = [])
    {
        // Link attributes
        $attr = '';
        foreach ($attributes as $key => $val) {
            $attr .= ' '.$key.'="'.htmlentities($val).'"';
        }

        $links = [];

        // Extract existing links and tags
        $value = preg_replace_callback('~(<a .*?>.*?</a>|<.*?>)~i', function ($match) use (&$links) {
            return '<'.array_push($links, $match[1]).'>';
        }, $value);

        // Extract text links for each protocol
        foreach ((array) $protocols as $protocol) {
            switch ($protocol) {
                case 'http':
                case 'https':
                    $value = preg_replace_callback('~(?:(https?)://([^\s<]+)|(www\.[^\s<]+?\.[^\s<]+))(?<![\.,:])~i', function ($match) use ($protocol, &$links, $attr) {
                        if ($match[1]) {
                            $protocol = $match[1];
                        }
                        $link = $match[2] ?: $match[3];

                        return '<'.array_push($links, "<a $attr href=\"$protocol://$link\">$link</a>").'>';
                    }, $value);
                    break;
                case 'mail':
                    $value = preg_replace_callback('~([^\s<]+?@[^\s<]+?\.[^\s<]+)(?<![\.,:])~', function ($match) use (&$links, $attr) {
                        return '<'.array_push($links, "<a $attr href=\"mailto:{$match[1]}\">{$match[1]}</a>").'>';
                    }, $value);
                    break;
                case 'twitter':
                    $value = preg_replace_callback('~(?<!\w)[@#](\w++)~', function ($match) use (&$links, $attr) {
                        return '<'.array_push($links, "<a $attr href=\"https://twitter.com/".($match[0][0] == '@' ? '' : 'search/%23').$match[1]."\">{$match[0]}</a>").'>';
                    }, $value);
                    break;
                default:
                    $value = preg_replace_callback('~'.preg_quote($protocol, '~').'://([^\s<]+?)(?<![\.,:])~i', function ($match) use ($protocol, &$links, $attr) {
                        return '<'.array_push($links, "<a $attr href=\"$protocol://{$match[1]}\">{$match[1]}</a>").'>';
                    }, $value);
                    break;
            }
        }

        // Insert all link
        return preg_replace_callback('/<(\d+)>/', function ($match) use (&$links) {
            return $links[$match[1] - 1];
        }, $value);
    }
}

/**
 * @param  $route
 * @return mixed
 *
 * Check if route exists
 */
if (! function_exists('route_has')) {
    function route_has($route)
    {
        return Route::has($route);
    }
}

if (! function_exists('get_pages')) {
    function get_pages()
    {
        $posts = Post::whereType('page')->orderBy('title', 'asc')->get();

        return $posts;
    }
}

if (! function_exists('cookie_message_html')) {
    function cookie_message_html()
    {
        $msg = get_option('cookie_alert.message');

        $link = "<a href='".route('post_proxy', get_option('privacy_policy_page'))."'>".__t('read_privacy_policy').'</a>';
        $msg = str_replace('{privacy_policy_url}', $link, $msg);

        return '<div class="cookie_notice_popup">
        <div class="cookie_notice_msg">'.$msg.'</div>
        <a href="" class="cookie-dismiss">Ok</a>
    </div>';
    }
}

if (! function_exists('clean_text')) {
    /** Plain text for titles / names: tags removed, whitespace trimmed. Escaped again on output with {{ }}. */
    function clean_text(?string $text = null): ?string
    {
        return $text === null ? null : trim(strip_tags($text));
    }
}

if (! function_exists('admin_view')) {
    /** An admin screen: the redesigned one when the summit theme is active and has it, otherwise the classic one. */
    function admin_view(string $name, array $data = []): View
    {
        $summit = 'themes.summit.admin.'.$name;

        return view(config('lms.theme') === 'summit' && view()->exists($summit) ? $summit : 'admin.'.$name, $data);
    }
}
