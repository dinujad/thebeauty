<?php

namespace App\Support;

use App\Models\Wishlist as WishlistModel;

/** Wishlist: stored in DB for customers, in session for guests (merged on login). */
class Wishlist
{
    private ?array $cache = null;

    public function ids(): array
    {
        if ($this->cache !== null) return $this->cache;
        if ($u = auth()->user()) return $this->cache = WishlistModel::where('user_id', $u->id)->pluck('product_id')->all();

        return $this->cache = session('wishlist', []);
    }

    public function has(int $id): bool { return in_array($id, $this->ids()); }

    public function toggle(int $id): bool
    {
        $this->cache = null;
        if ($u = auth()->user()) {
            $row = WishlistModel::where('user_id', $u->id)->where('product_id', $id)->first();
            if ($row) { $row->delete(); return false; }
            WishlistModel::create(['user_id' => $u->id, 'product_id' => $id]);

            return true;
        }
        $ids = session('wishlist', []);
        if (in_array($id, $ids)) { session(['wishlist' => array_values(array_diff($ids, [$id]))]); return false; }
        $ids[] = $id;
        session(['wishlist' => $ids]);

        return true;
    }

    public function mergeSession(): void
    {
        $this->cache = null;
        if (! ($u = auth()->user())) return;
        foreach (session('wishlist', []) as $id) WishlistModel::firstOrCreate(['user_id' => $u->id, 'product_id' => $id]);
        session()->forget('wishlist');
    }
}
