<?php

namespace Jacq;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Jacq\Services\Tools;

class NomService
{
    private array $queryServices = [61];   // which nom services should be queried right here
    private array $useParam2 = [61 => true];  // wheather to use param2 or not when generating the image link

    public function getLinks(int $taxonID): array
    {
        $labels = array();
        try {
            $db = DbAccess::ConnectTo('INPUT');

            $rows = $db->query("SELECT serviceID
                                FROM herbar_view.view_taxon_link_service         
                                WHERE taxonID = $taxonID")
                       ->fetch_all(MYSQLI_ASSOC);
            foreach ($rows as $row) {
                $labels[$row['serviceID']] = $this->getLink($taxonID, $row['serviceID']);
            }
            $taxonParts = array();
            foreach ($this->queryServices as $serviceID) {
                if (empty($labels[$serviceID])) {
                    if (empty($taxonParts)) {   // query database once only
                        $db->query("CALL herbar_view.GetScientificNameComponents($taxonID,@genericEpithet,@specificEpithet,@infraspecificRank,@infraspecificEpithet,@author)");
                        // execute the second query to get values from OUT parameter
                        $taxonParts = $db->query("SELECT @genericEpithet, @specificEpithet, @infraspecificRank, @infraspecificEpithet, @author,
                                                 `herbar_view`.GetScientificNameNoAuthor($taxonID, 0) AS scinameNoAuthor")
                                         ->fetch_assoc();
                        $taxonParts['sciname'] = Tools::getScientificName($taxonID, false, false);
                        $taxonParts['taxonID'] = $taxonID;
                    }
                    $res = $this->queryService($serviceID, $taxonParts);
                    if (!empty($res['param1'])) {
                        $labels[$serviceID] = $this->getLink($taxonID, $serviceID);
                    }

                }
            }
        } catch (Exception $e) {
            error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
        }

        return $labels;
    }

    public function getLink(int $taxonID, int $serviceID): string
    {
        try {
            $db = DbAccess::ConnectTo('INPUT');

            $row = $db->query("SELECT url_head, param1, param2, provider, serviceID
                                FROM herbar_view.view_taxon_link_service         
                                WHERE taxonID = $taxonID
                                 AND serviceID = $serviceID")
                      ->fetch_assoc();
            if (!empty($row)) {
                return "<a href='{$row['url_head']}{$row['param1']}' title='{$row['provider']}' target='_blank'>"
                     . "<img src='webimages/nomService/serviceID{$row['serviceID']}"
                     . (!empty($this->useParam2[$row['serviceID']]) ? "_" . $row['param2'] : '')
                     . "_logo.png' alt='{$row['provider']}' height='30px'>"
                     . "</a>";
            }
        } catch (Exception $e) {
            error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
        }

        return "";
    }

    private function queryService(int $serviceID, array $taxonParts): array
    {
        $res = ['param1' => 0, 'param2' => null];
        switch ($serviceID) {
            case 61:
                try {
                    $settings = Settings::Load();
                    $db = DbAccess::ConnectTo('INPUT');

                    $client = new Client(['timeout' => 30, 'http_errors' => false]);
                    $response = $client->get(
                        "https://api.iucnredlist.org/api/v4/taxa/scientific_name?"
                            . "genus_name=" . rawurlencode($taxonParts['@genericEpithet'])
                            . (($taxonParts['@specificEpithet']) ? "&species_name=" . rawurlencode($taxonParts['@specificEpithet']) : "")
                            . (($taxonParts['@infraspecificEpithet']) ? "&infra_name=" . rawurlencode($taxonParts['@infraspecificEpithet']) : ""),
                        [
                            'headers' => [
                                'Authorization' => $settings->get('TOKENS', 'IUCN Redlist')
                            ],
                            'verify' => false
                        ]
                    );
                    if ($response->getStatusCode() == 200) {
                        $data = json_decode($response->getBody()->getContents(), true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
                        if (!empty($data['taxon']['scientific_name']) && $data['taxon']['scientific_name'] == $taxonParts['scinameNoAuthor'] && !empty($data['assessments'])) {
                            foreach ($data['assessments'] as $assessment) {
                                if (!empty($assessment['red_list_category_code'])) {
                                    $res = [
                                        'param1' => $data['taxon']['sis_id'],
                                        'param2' => $assessment['red_list_category_code']
                                    ];
                                    $db->query("INSERT INTO tbl_nom_service_names SET 
                                                 taxonID   = {$taxonParts['taxonID']},
                                                 serviceID = $serviceID,
                                                 param1    = '{$res['param1']}',
                                                 param2    = '{$res['param2']}',
                                                 auto      = 1");
                                    break;
                                }
                            }
                        }
                    }
                } catch (GuzzleException $e) {
                    error_log("SEVERE Guzzle-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
                } catch (Exception $e) {
                    error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
                }

                break;
        }

        return $res;
    }
}
