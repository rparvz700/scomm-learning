<?php

namespace App\Livewire\Shell;

use App\Models\Course;
use Illuminate\Support\Collection;
use Livewire\Component;

/** Header search box with live course suggestions (courses only for now; sessions and surveys join later). */
class Search extends Component
{
    public string $query = '';

    /** @return Collection<int, Course> */
    public function getSuggestionsProperty(): Collection
    {
        $term = trim($this->query);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        $company = auth()->user()?->company_name;

        return Course::query()
            ->where('status', 1)
            ->whereIn('company', array_filter([$company, 'all']))
            ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->orderByDesc('rating_count')
            ->limit(6)
            ->get(['id', 'title', 'slug']);
    }

    public function submit()
    {
        return redirect()->route('courses', ['q' => trim($this->query)]);
    }

    public function render()
    {
        return view('livewire.shell.search');
    }
}
