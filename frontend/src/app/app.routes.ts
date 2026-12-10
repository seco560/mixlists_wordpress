import { Routes } from '@angular/router';

/**
 * Every page is lazy-loaded; route params and query params bind to component inputs.
 * Top-level paths must match MIXLISTS_THEME_SPA_ROUTES in the theme's functions.php,
 * which tells WordPress to serve the app shell for them.
 */
export const routes: Routes = [
  { path: '', loadComponent: () => import('./features/home/home').then((m) => m.Home) },
  {
    path: 'mixlists',
    loadComponent: () => import('./features/mixlists/mixlist-list').then((m) => m.MixlistList),
  },
  {
    path: 'mixlists/:slug',
    loadComponent: () =>
      import('./features/mixlists/mixlist-detail').then((m) => m.MixlistDetailPage),
  },
  {
    path: 'artists',
    loadComponent: () => import('./features/artists/artist-list').then((m) => m.ArtistList),
  },
  {
    path: 'artists/:id',
    loadComponent: () => import('./features/artists/artist-detail').then((m) => m.ArtistDetailPage),
  },
  {
    path: 'albums',
    loadComponent: () => import('./features/albums/album-list').then((m) => m.AlbumList),
  },
  {
    path: 'albums/:id',
    loadComponent: () => import('./features/albums/album-detail').then((m) => m.AlbumDetailPage),
  },
  {
    path: 'songs',
    loadComponent: () => import('./features/songs/song-list').then((m) => m.SongList),
  },
  {
    path: 'songs/:id',
    loadComponent: () => import('./features/songs/song-detail').then((m) => m.SongDetailPage),
  },
  {
    path: 'genres',
    loadComponent: () => import('./features/catalog/genre-list').then((m) => m.GenreList),
  },
  {
    path: 'genres/:genre',
    loadComponent: () => import('./features/artists/artist-list').then((m) => m.ArtistList),
  },
  {
    path: 'labels',
    loadComponent: () => import('./features/catalog/label-list').then((m) => m.LabelList),
  },
  {
    path: 'labels/:label',
    loadComponent: () => import('./features/albums/album-list').then((m) => m.AlbumList),
  },
  {
    path: 'search',
    loadComponent: () => import('./features/search/search').then((m) => m.SearchPage),
  },
  // Any other single segment is a WordPress Page (/about); ContentPage shows not-found if there's none.
  {
    path: ':slug',
    loadComponent: () => import('./features/pages/content-page').then((m) => m.ContentPage),
  },
  { path: '**', loadComponent: () => import('./features/home/not-found').then((m) => m.NotFound) },
];
