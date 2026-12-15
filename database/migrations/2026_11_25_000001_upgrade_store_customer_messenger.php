<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_contact_messages') || ! Schema::hasTable('store_contact_replies')) {
            throw new \RuntimeException('Run database/08_storefront_customer_service.sql before the Sarana Messenger upgrade.');
        }

        if (Schema::hasTable('store_contact_replies')) {
            if (! Schema::hasColumn('store_contact_replies', 'reply_to_id')) {
                Schema::table('store_contact_replies', function (Blueprint $table): void {
                    $table->unsignedBigInteger('reply_to_id')->nullable()->after('sender_user_id');
                    $table->index('reply_to_id', 'idx_store_contact_reply_parent');
                });
            }

            if (! Schema::hasColumn('store_contact_replies', 'edited_at')) {
                Schema::table('store_contact_replies', function (Blueprint $table): void {
                    $table->timestamp('edited_at')->nullable()->after('read_at');
                });
            }

            if (! Schema::hasColumn('store_contact_replies', 'deleted_at')) {
                Schema::table('store_contact_replies', function (Blueprint $table): void {
                    $table->timestamp('deleted_at')->nullable()->after('edited_at');
                });
            }

            // An attachment-only voice/photo message has no text body. Existing messages remain unchanged.
            DB::statement('ALTER TABLE `store_contact_replies` MODIFY `body` TEXT NULL');
        }

        if (! Schema::hasTable('store_contact_attachments')) {
            Schema::create('store_contact_attachments', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('contact_message_id');
                $table->unsignedBigInteger('contact_reply_id')->nullable();
                // users.user_id is a signed BIGINT in the existing project schema.
                $table->bigInteger('uploaded_by_user_id')->nullable()->index('idx_sc_attachment_uploader');
                $table->string('disk', 40)->default('local');
                $table->string('path', 500);
                $table->string('original_name', 255);
                $table->string('mime_type', 150);
                $table->unsignedBigInteger('file_size');
                $table->string('file_kind', 20);
                $table->unsignedSmallInteger('duration_seconds')->nullable();
                $table->timestamps();

                $table->index(['contact_message_id', 'id'], 'idx_sc_attachment_conversation');
                $table->index('contact_reply_id', 'idx_sc_attachment_reply');
                $table->foreign('contact_message_id', 'fk_sc_attachment_conversation')
                    ->references('id')->on('store_contact_messages')->cascadeOnDelete();
                $table->foreign('contact_reply_id', 'fk_sc_attachment_reply')
                    ->references('id')->on('store_contact_replies')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('store_contact_reply_reactions')) {
            Schema::create('store_contact_reply_reactions', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('reply_id');
                // users.user_id is signed in this project's current MariaDB schema.
                $table->bigInteger('user_id');
                $table->string('emoji', 32);
                $table->timestamps();

                $table->unique(['reply_id', 'user_id'], 'uq_sc_reaction_user_reply');
                $table->index('user_id', 'idx_sc_reaction_user');
                $table->foreign('reply_id', 'fk_sc_reaction_reply')
                    ->references('id')->on('store_contact_replies')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_contact_reply_reactions');
        Schema::dropIfExists('store_contact_attachments');

        if (Schema::hasTable('store_contact_replies')) {
            $drop = array_values(array_filter(
                ['reply_to_id', 'edited_at', 'deleted_at'],
                fn (string $column): bool => Schema::hasColumn('store_contact_replies', $column)
            ));
            if ($drop !== []) {
                Schema::table('store_contact_replies', function (Blueprint $table) use ($drop): void {
                    $table->dropColumn($drop);
                });
            }
            DB::table('store_contact_replies')->whereNull('body')->update(['body' => '']);
            DB::statement('ALTER TABLE `store_contact_replies` MODIFY `body` TEXT NOT NULL');
        }
    }
};
