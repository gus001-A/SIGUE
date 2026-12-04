<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Recurso del banco compartido de SIGUE (no pertenece a una sola institución). */
class BankResource extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public const KINDS = ['pdf' => 'PDF', 'word' => 'Word', 'excel' => 'Excel', 'powerpoint' => 'PowerPoint', 'video' => 'Video',
        'imagen' => 'Imagen', 'enlace' => 'Enlace', 'archivo' => 'Archivo'];

    public static function kindFor(?string $fileName, ?string $url = null): string
    {
        if ($url) {
            return preg_match('/youtu\.?be|vimeo\.com|\.(mp4|webm|mov)(\?|$)/i', $url) ? 'video' : 'enlace';
        }
        $ext = strtolower(pathinfo((string) $fileName, PATHINFO_EXTENSION));
        return match (true) {
            $ext === 'pdf' => 'pdf',
            in_array($ext, ['doc', 'docx', 'odt', 'rtf', 'txt'], true) => 'word',
            in_array($ext, ['xls', 'xlsx', 'ods', 'csv'], true) => 'excel',
            in_array($ext, ['ppt', 'pptx', 'odp'], true) => 'powerpoint',
            in_array($ext, ['mp4', 'webm', 'mov', 'avi', 'mkv', 'mp3', 'wav', 'ogg'], true) => 'video',
            in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true) => 'imagen',
            default => 'archivo',
        };
    }

    /** Dirección para abrirlo: el archivo guardado en SIGUE o el enlace externo. */
    public function openUrl(): string
    {
        return $this->path ? route('banco.recursos.archivo', $this) : (string) $this->url;
    }

    public function present(?int $me = null): array
    {
        return [
            'id' => $this->id, 'subject' => $this->subject, 'level' => $this->level, 'topic' => $this->topic, 'title' => $this->title,
            'description' => $this->description, 'kind' => $this->kind, 'kind_label' => self::KINDS[$this->kind] ?? 'Archivo',
            'file_name' => $this->file_name, 'size' => $this->size, 'url' => $this->openUrl(), 'external' => ! $this->path,
            'author' => $this->author, 'uses' => $this->uses, 'mine' => $me && $this->user_id === $me,
            'created' => $this->created_at?->isoFormat('D MMM YYYY'),
        ];
    }
}
