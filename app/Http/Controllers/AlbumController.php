<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AlbumController extends Controller
{
    public function addAlbum(Request $request) {
        $incomingFields = $request->validate([
            'title' => 'required',
            'author' => 'required',
            'genre_id' => 'required',
            'label' => 'required',
            'release_date' => 'required',
            'country_id' => 'required',
            'cover' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'format' => 'nullable',
            'notes' => 'nullable',
            'tracks' => 'required|array|min:1',
        ]);

       /* if ($request->hasFile('cover')) {
            $incomingFields['cover'] = $request->file('cover')->store('images', 'public');
        } */

        $incomingFields['cover'] = Storage::disk('cloudinary')->put('images', $incomingFields['cover']);

        $incomingFields['title'] = strip_tags($incomingFields['title']);
        $incomingFields['author'] = strip_tags($incomingFields['author']);
        $incomingFields['genre_id'] = strip_tags($incomingFields['genre_id']);

        $album = Album::create($incomingFields);

        foreach ($incomingFields['tracks'] as $data) {
        if ($data['position'] !== null && $data['song_title'] !== null && $data['artist'] !== null && $data['duration'] !== null) {
            $album->tracks()->create([
                'position' => $data['position'],
                'artist' => $data['artist'],
                'song_title' => $data['song_title'],
                'duration' => $data['duration'],
            ]);
        }
            
        }
    }

    public function editAlbum(Album $album, Request $request) {
        $incomingFields = $request->validate([
            'title' => 'nullable',
            'author' => 'nullable',
            'genre_id' => 'nullable',
            'label' => 'nullable',
            'release_date' => 'nullable',
            'country_id' => 'nullable',
            'format' => 'nullable',
            'cover' => 'nullable',
            'new_cover' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'notes' => 'nullable',
            'tracks' => 'nullable|array|min:1',
        ]);

       /* if ($request->hasFile('cover')) {
            $incomingFields['cover'] = $request->file('cover')->store('images', 'public');
        } */

        //$incomingFields['cover'] = Storage::disk('cloudinary')->put('images', $incomingFields['cover']);


        $incomingFields['title'] = strip_tags($incomingFields['title']);
        $incomingFields['author'] = strip_tags($incomingFields['author']);
        $incomingFields['genre_id'] = strip_tags($incomingFields['genre_id']);
        $albumId = $album->id;

        foreach ($incomingFields as $key => $value) {
            if (($value != null || $value != "") && $key != 'tracks' && $key != 'new_cover') {
                $album = Album::where('id', $albumId)->update([$key => $value]);
            } 
        }

        $incomingFields['new_cover'] = $request->file('new_cover')->storeOnCloudinaryAs('images', DB::table('albums')->select('cover')->where('id', $albumId)->get() . '.' . $incomingFields['new_cover']->getClientOriginalExtension(), 'cloudinary');

        $deletedIndex = null;
        $deletedCount = 0;

        for ($i=0; $i < count($incomingFields['tracks']); $i++) { 
            if ($incomingFields['tracks'][$i]['deleted'] == 'true') {
                $deletedIndex = $i;
                break;
            }
        }

        if ($deletedIndex != null) {
            for ($i=$deletedIndex; $i < count($incomingFields['tracks']) - 1; $i++) { 
                if ($incomingFields['tracks'][$i + 1]['deleted'] == 'true') {
                    $deletedCount += 1;
                    continue;
                } else {
                    $incomingFields['tracks'][$i + 1]['position'] = ((int)$incomingFields['tracks'][$i + 1]['position']) - ($deletedCount + 1);
                }
            }
        }

        foreach ($incomingFields['tracks'] as $data) {
            if ($data['deleted'] == 'true') {
                Track::where(['album_id' => $albumId, 'id' => $data['id']])->delete();
            } else {
                Track::where(['album_id' => $albumId, 'id' => $data['id']])->update([
                    'position' => $data['position'],
                    'artist' => $data['artist'],
                    'song_title' => $data['song_title'],
                    'duration' => $data['duration'],
                ]);
            }
        }
    }

    public function filterAlbums(Request $request)
    {   

        $genres = $request->input('genres', []);
        $countries = $request->input('countries', []);
        $decades = $request->input('decades', []);

        if (!empty($genres) || !empty($countries) || !empty($decades)) {
            $albums = DB::table('albums')
                ->when(!empty($genres), function ($query) use ($genres) {
                    $query->whereIn('genres.id', $genres);
                })
                ->when(!empty($countries), function ($query) use ($countries) {
                    $query->whereIn('countries.country_name', $countries);
                }) 
                
                ->when(!empty($decades), function ($query) use ($decades) {
                    // Group decade ranges so the OR'ed ranges are wrapped in parentheses
                    $query->where(function ($q) use ($decades) {
                        $q->whereBetween(DB::raw('YEAR(albums.release_date)'), [$decades[0], $decades[0] + 9]);

                        if (count($decades) > 1) {
                            for ($i = 1; $i < count($decades); $i++) {
                                $q->orWhereBetween(DB::raw('YEAR(albums.release_date)'), [$decades[$i], $decades[$i] + 9]);
                            }
                        }
                    });
                })
                ->join('genres', 'genres.id', '=', 'albums.genre_id')
                ->join('countries', 'countries.id', '=', 'albums.country_id')
                ->select(
                    'albums.*',
                    'genres.genre_title as genre',
                    'countries.country_name as country',
                )
                ->get();
        } else {
            $albums = DB::table('albums')
                ->join('genres', 'genres.id', '=', 'albums.genre_id')
                ->join('countries', 'countries.id', '=', 'albums.country_id')
                ->select(
                    'albums.*',
                    'genres.genre_title as genre',
                    'countries.country_name as country',
                )
                ->get();
        }
           
        return response()->json($albums);
    }
/*
    public function getCountries(Request $request)
    {
        $countries = $request->input('countries', []);

        if (empty($countries)) {
            $albums = Album::query()
            ->when(!empty($countries), function ($query) use ($countries) {
                $query->whereIn('country', $countries);
            })
            ->get();
        } else {
            $albums = Album::all();
        }
       
        return response()->json($albums);
    }

    public function getDecades(Request $request)
    {
        $decades = $request->input('decades', []);

        if (empty($decades)) {
            $albums = DB::table('albums')
                ->whereIn(DB::raw('YEAR(albums.release_date)'), $decades)
                ->join('genres', 'genres.id', '=', 'albums.genre_id')
                ->select(
                    'albums.*',
                    'genres.genre_title as genre',
                )
                ->get();
        } else {
            $albums = Album::all();
        }
        return response()->json($albums);
    }
*/
     
}
