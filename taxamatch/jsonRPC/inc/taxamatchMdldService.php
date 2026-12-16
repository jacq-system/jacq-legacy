<?php
/**
 * taxamatchMdld service class
 *
 * @package taxamatchMdldService
 * @subpackage classes
 */
class taxamatchMdldService {

    var $registeredDataBases=array(
        'vienna' => array(
            'name'   => 'Virtual Herbarium Vienna',
            'params' => array('NearMatch'=>true,'showSy'=>'true')
        ),
        'vienna_common' => array(
            'name'   => 'Virtual Herbarium Vienna common names',
            'params' => array('NearMatch'=>true,'showSy'=>'true')
        ),
        'col2010ac' => array(
            'name'   => 'Catalogue of Life 2010',
            'params' => array('NearMatch'=>true,'showSy'=>'false')
        ),
        'col2011ac' => array(
            'name'   => 'Catalogue of Life 2011',
            'params' => array('NearMatch'=>true,'showSy'=>'false')
        ),
        'fe' => array(
            'name'   => 'Fauna Europea',
            'params' => array('NearMatch'=>true,'showSy'=>'false')
        ),
        'fev2' => array(
            'name'   => 'Fauna Europea v2',
            'params' => array('NearMatch'=>true,'showSy'=>'false')
        ),
    );

    /*******************\
    |                   |
    |  public functions |
    |                   |
    \*******************/

    /**
     * get all databases with options
     *
     * @param
     * @return array result of all searches
     */
    public function getDatabases()
    {
        return $this->registeredDataBases;
    }


    /**
     * get all possible matches against one or more chosend databases
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true (default is false)
     * @param string[optional] $herbarium use this database (freud, col or faeu or all, default is freud)
     * @return array result of all searches
     */
    public function getMatchesService($database = '', $searchitem = '', $params = array())
    {
        if (!isset($params['NearMatch'])) {
            $params['NearMatch'] = false;
        }
        if (!isset($params['showSy'])) {
            $params['showSy'] = false;
        }
        $params['includeCommonNames'] = (isset($params['includeCommonNames']) && $params['includeCommonNames']) ? true : false;

        if ($database == 'vienna') {
            if ($params['showSy'] == true) {
                return $this->getMatchesWithSynonyms($searchitem, $params['NearMatch']);
            } else {
                return $this->getMatchesFreud($searchitem, $params['NearMatch'], $params['includeCommonNames']);
            }
        } elseif ($database == 'vienna_common') {
            if ($params['showSy'] == true) {
                return $this->getMatchesCommonNamesWithSynonyms($searchitem, $params['NearMatch']);
            } else {
                return $this->getMatchesCommonNames($searchitem, $params['NearMatch']);
            }
        } elseif ($database == 'col2010ac') {
            return $this->getMatchesCol($searchitem, $params['NearMatch']);
        } elseif ($database == 'col2011ac') {
            return $this->getMatchesCol2011($searchitem, $params['NearMatch']);
        } elseif ($database == 'fe') {
            return $this->getMatchesFaunaEuropaea($searchitem, $params['NearMatch']);
        } elseif ($database == 'fev2') {
            return $this->getMatchesFaunaEuropaeav2($searchitem, $params['NearMatch']);
        } else {
            return $this->getMatchesMulti($searchitem, $params['NearMatch'], $database);
        }
    }


    /**
     * get all possible matches against one or more chosend databases
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true (default is false)
     * @param string[optional] $herbarium use this database (freud, col or faeu or all, default is freud)
     * @return array result of all searches
     */
    public function getMatchesMulti($searchtext, $withNearMatch = false, $herbarium = 'freud'){
        if ($herbarium == 'all') $herbarium = 'freud,col,faeu';
        $herbs = explode(',', $herbarium);
        // split the input at newlines into several queries
        $searchItems = preg_split("[\n|\r]", $searchtext, -1, PREG_SPLIT_NO_EMPTY);
        // base definition of the return array
        $matches = array('error'  => '',
            'result' => array());
        foreach ($searchItems as $searchItem) {
            foreach ($herbs as $herb) {
                switch (trim($herb)) {
                    case 'freud': $match = $this->getMatchesFreud($searchItem, $withNearMatch);		 break;
                    case 'col':   $match = $this->getMatchesCol($searchItem, $withNearMatch);		   break;
                    case 'faeu':  $match = $this->getMatchesFaunaEuropaea($searchItem, $withNearMatch); break;
                    default:      $match = ['error' => '', 'result' => []];
                }
                foreach ($match['result'] as $result) {  // just for safety, should be just one
                    $matches['result'][] = $result;
                }
                $matches['error'] = $match['error'];
                if ($matches['error']) {
                    return $matches;    // something went wrong -> abort everything and return
                }
            }
        }
        return $matches;
    }


    /**
     * get all possible matches against the virtual herbaria
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true
     * @param bool $includeCommonNames include common names in response
     * @return array result of all searches
     */
    public function getMatchesFreud ($searchtext, $withNearMatch = false, $includeCommonNames = false)
    {
        $herbarium = new cls_herbarium_jacq();
        return $herbarium->getMatches($searchtext, $withNearMatch, $includeCommonNames);
    }


    /**
     * get all possible matches against the catalogue of life
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true
     * @return array result of all searches
     */
    public function getMatchesCol ($searchtext, $withNearMatch = false)
    {
        $herbarium = new cls_herbarium_col();
        return $herbarium->getMatches($searchtext, $withNearMatch);
    }

    /**
     * get all possible matches against the catalogue of life
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true
     * @return array result of all searches
     */
    public function getMatchesCol2011 ($searchtext, $withNearMatch = false)
    {
        $herbarium = new cls_herbarium_col2011();
        return $herbarium->getMatches($searchtext, $withNearMatch);
    }


    /**
     * get all possible matches against the fauna europaea
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true
     * @return array result of all searches
     */
    public function getMatchesFaunaEuropaea ($searchtext, $withNearMatch = false)
    {
        $herbarium = new cls_herbarium_faeu();
        return $herbarium->getMatches($searchtext, $withNearMatch);
    }

    /**
     * get all possible matches against the fauna europaeav2
     *
     * @param String $searchtext taxon string(s) to search for
     * @param bool[optional] $withNearMatch use near_match if true
     * @return array result of all searches
     */
    public function getMatchesFaunaEuropaeav2 ($searchtext, $withNearMatch = false)
    {

        $herbarium = new cls_herbarium_faeuv2();
        return $herbarium->getMatches($searchtext, $withNearMatch);
    }


// BP, 07.2010
    /**
     * get all possible matches plus the synonyms
     *
     * @param String $searchtext taxon string(s) to search for
     * @return array result of all searches including synonyms
     */
    public function getMatchesWithSynonyms ($searchtext, $withNearMatch = false)
    {
        $herbarium = new cls_herbarium_jacq();
        return $herbarium->getMatchesWithSynonyms($searchtext, $withNearMatch);
    }


    public function getMatchesCommonNames ($searchtext, $withNearMatch = false)
    {
        $herbarium = new cls_herbarium_jacq();
        return $herbarium->getMatchesCommonNames($searchtext, $withNearMatch);
    }


    public function getMatchesCommonNamesWithSynonyms ($searchtext, $withNearMatch = false)
    {
        $herbarium = new cls_herbarium_jacq();
        return $herbarium->getMatchesCommonNamesWithSynonyms($searchtext, $withNearMatch);
    }






    /*********************\
    |                     |
    |  private functions  |
    |                     |
    \*********************/

} // class taxamatchMdldService
