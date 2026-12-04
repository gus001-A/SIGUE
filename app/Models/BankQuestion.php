<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Pregunta del banco compartido de SIGUE: siempre trae su justificación (por qué esa es la respuesta). */
class BankQuestion extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['question' => 'array'];

    public function present(?int $me = null): array
    {
        return [
            'id' => $this->id, 'subject' => $this->subject, 'level' => $this->level, 'topic' => $this->topic,
            'question' => $this->question, 'justification' => $this->justification,
            'author' => $this->author, 'uses' => $this->uses, 'mine' => $me && $this->user_id === $me,
            'created' => $this->created_at?->isoFormat('D MMM YYYY'),
        ];
    }
}
