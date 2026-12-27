<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\PeopleRecommendations;
use App\Services\PeopleSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeopleController extends Controller
{
    public function index(Request $request, PeopleSearch $search, PeopleRecommendations $recommendations): View
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:80']]);
        $term = trim($data['q'] ?? '');
        $viewer = $request->user();
        $followingIds = $viewer->following()->pluck('users.id');
        $people = $term === ''
            ? $recommendations->for($viewer, 8)
            : $search->query($viewer, $term)->whereKeyNot($viewer->id)
                ->paginate(16, ['id', 'first_name', 'last_name', 'username', 'avatar_path'])->withQueryString();

        return view('pages.user.find-people', compact('term', 'people', 'followingIds'));
    }
}
