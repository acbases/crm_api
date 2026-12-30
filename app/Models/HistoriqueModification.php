<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoriqueModification extends Model
{
    protected $table = 'historique_modification';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'table_modifiee',
        'idenregistrement',
        'champ',
        'ancienne_valeur',
        'nouvelle_valeur',
        'action',
        'idvisite',
        'matricule',
        'date_modification',
    ];

    protected $casts = [
        'date_modification' => 'datetime',
    ];

    /**
     * Enregistre une trace : qui a modifié quoi, valeur avant / après, et quand.
     */
    public static function tracer(
        string $table,
        int $idEnregistrement,
        string $champ,
        $ancienneValeur,
        $nouvelleValeur,
        ?string $matricule,
        ?string $action = null,
        ?int $idVisite = null
    ): self {
        return self::create([
            'table_modifiee' => $table,
            'idenregistrement' => $idEnregistrement,
            'champ' => $champ,
            'ancienne_valeur' => $ancienneValeur === null ? null : (string) $ancienneValeur,
            'nouvelle_valeur' => $nouvelleValeur === null ? null : (string) $nouvelleValeur,
            'action' => $action,
            'idvisite' => $idVisite,
            'matricule' => $matricule,
            'date_modification' => now(),
        ]);
    }

    public function visite()
    {
        return $this->belongsTo(Visite::class, 'idvisite', 'id');
    }

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'matricule', 'matricule');
    }
}
