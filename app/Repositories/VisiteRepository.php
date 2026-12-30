<?php

namespace App\Repositories;

use App\Models\HistoriqueModification;
use App\Models\ProduitClient;
use App\Models\RefPrixProduit;
use App\Models\Visite;
use App\Models\ViewVisiteDetails;
use App\Models\ViewVisitePlv;
use Illuminate\Support\Facades\DB;

class VisiteRepository
{
    public function all()
    {
        return Visite::with([
            'client.categorieClient',
            'categorieVisite',
            'typeVisite',
            'utilisateur'
        ])->get();
    }

    public function find($id)
    {
        return Visite::with([
            'client.categorieClient',
            'categorieVisite',
            'typeVisite',
            'utilisateur'
        ])->find($id);
    }

    public function create(array $data)
    {
        $data['delete'] = $data['delete'] ?? false;

        return Visite::create($data);
    }
    public function update($id, array $data)
    {
        $visite = Visite::find($id);

        try {
            $visite->update($data);
            return $visite->fresh();
        } catch (\Throwable $e) {
            dd([
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }
    }

    /**
     * Transfère une visite vers un autre client :
     *  - visite.idclient
     *  - produit_client.idclient des produits rapportés dans cette visite
     *    (liés via ref_prix_produit.idproduit -> produit_client.id)
     * Chaque valeur modifiée est tracée dans historique_modification
     * (qui, valeur avant, valeur après, date).
     */
    public function changeClientVisite($id, int $idClient, string $matriculeModif)
    {
        return DB::transaction(function () use ($id, $idClient, $matriculeModif) {
            $action = 'changement_client_visite';
            $visite = Visite::lockForUpdate()->find($id);

            if (!$visite) {
                return null;
            }

            $ancienClient = $visite->idclient;
            if ($ancienClient != $idClient) {
                $visite->update(['idclient' => $idClient]);
                HistoriqueModification::tracer('visite', $visite->id, 'idclient', $ancienClient, $idClient, $matriculeModif, $action, $visite->id);
            }

            $refPrixProduits = RefPrixProduit::where('idvisite', $visite->id)->get();

            foreach ($refPrixProduits as $refPrix) {
                $produitClient = ProduitClient::find($refPrix->idproduit);

                if (!$produitClient || $produitClient->idclient == $idClient) {
                    continue;
                }

                $usedByOtherVisite = RefPrixProduit::where('idproduit', $produitClient->id)
                    ->where('idvisite', '<>', $visite->id)
                    ->exists();

                if ($usedByOtherVisite) {
                    // produit_client partagé avec une autre visite : on ne le modifie pas,
                    // on rattache cette visite à une ligne propre au nouveau client.
                    $nouveau = ProduitClient::create([
                        'idclient' => $idClient,
                        'idproduit' => $produitClient->idproduit,
                    ]);
                    HistoriqueModification::tracer('produit_client', $nouveau->id, 'creation', null, "idclient={$idClient}, idproduit={$produitClient->idproduit}", $matriculeModif, $action, $visite->id);

                    $ancienIdProduit = $refPrix->idproduit;
                    $refPrix->update(['idproduit' => $nouveau->id]);
                    HistoriqueModification::tracer('ref_prix_produit', $refPrix->id, 'idproduit', $ancienIdProduit, $nouveau->id, $matriculeModif, $action, $visite->id);
                } else {
                    $ancienClientProduit = $produitClient->idclient;
                    $produitClient->update(['idclient' => $idClient]);
                    HistoriqueModification::tracer('produit_client', $produitClient->id, 'idclient', $ancienClientProduit, $idClient, $matriculeModif, $action, $visite->id);
                }
            }

            return $this->find($visite->id);
        });
    }

    public function getVisiteByIdClient($id)
    {
        return Visite::where('idclient', $id)->with([
            'client.categorieClient',
            'categorieVisite',
            'typeVisite'
        ])->get();
    }
    public function getVisiteByIdUtilisateur($id)
    {
        return Visite::where('idutilisateur', $id)->with([
            'client.categorieClient',
            'categorieVisite',
            'typeVisite'
        ])->get();
    }
    public function getVisitesByIdClientAndIdUtilisateurAndStatutZero($idClient, $idUtilisateur)
    {
        return Visite::where('idclient', $idClient)
            ->where('idutilisateur', $idUtilisateur)
            ->where('statut', 0)
            ->with([
                'client.categorieClient',
                'categorieVisite',
                'typeVisite',
            ])
            ->get();
    }
    public function getViewVisiteDetailsByIdVisite($id)
    {
        // 2. Query the view model just like a regular table
        return ViewVisiteDetails::where('id_visite', $id)->get();
    }
    public function getViewVisitePlvByIdVisite($id)
    {
        // 2. Query the view model just like a regular table
        return ViewVisitePlv::where('id_visite', $id)->get();
    }

    public function getVisitesActif()
    {
        return Visite::where('delete', false)->with([
            'client.categorieClient',
            'categorieVisite',
            'typeVisite',
            'utilisateur'
        ])->get();
    }

    public function deleteVisite($id)
    {
        $visite = Visite::find($id);

        if (!$visite) {
            return null;
        }

        $visite->delete = true;
        $visite->save();

        return $visite;
    }
}
