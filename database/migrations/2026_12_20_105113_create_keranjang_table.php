<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keranjang', function (Blueprint $t) {
            $t->id('id_keranjang');
            $t->unsignedBigInteger('id_user');
            $t->unsignedBigInteger('id_produk');
            $t->timestamps();
            $t->unique(['id_user', 'id_produk'], 'uq_keranjang_user_produk');
            $t->foreign('id_user', 'fk_keranjang_user')->references('id_user')->on('users')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('id_produk', 'fk_keranjang_produk')->references('id_produk')->on('produk')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keranjang');
    }
};