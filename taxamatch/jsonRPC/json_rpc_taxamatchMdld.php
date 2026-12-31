<?php
/**
 * Biological Namestring parser and comparison tool based on
 * TAXAMATCH developed by Tony Rees, November 2008 (Tony.Rees@csiro.au)
 *
 * establishes a class with the public function "getMatches" -
 * subsequently calculates the distance based on the MDLD algorithm implemented
 * as an UDF in a MYSQL environment.
 *
 * Input Namestrings seperated by LF are compared against a defined reference Nameslist
 * and results are provided in an array of matches.
 *
 * @author Johannes Schachner <joschach@ap4net.at>
 * @since 21.09.2009
 */

/**
 * this is a json RPC server established using the jsonrpcphp project
 * (http://jsonrpcphp.org/)
 *
 * it returns an array with all search results and any occurred errors
 * format of the array is as follows:
 * array (
 * 'error' => ''									   string containing all errors
 * 'result' => array (								 array of all results
 *   0 => array (									  first search
 *	 'searchtext' => '',							 given taxon to search for
 *	 'searchtextNearmatch' => '',					the changed taxon if nearmatch is on, empty otherwise
 *	 'rowsChecked' => 0,							 how many rows were checked to find the results
 *	 'type' => 'uni' | 'multi' | 'common'			uninomial (species empty), multi (species filled) or common name (distance and ration of results only in species array)
 *	 'out' => ''									 result in a formatted string (usually empty)
 *	 'database' => 'freud' | 'col' | 'faeu'		  used database (freud...virtual herbaria, col...catalog of life, faeu...fauna europaea)
 *	 'searchresult' => array (					   here come the results
 *	   0 => array (								  first genus we've found
 *		 'genus' => '',							  taxon of the genus (if found) or empty
 *		 'distance' => 0,							distance of the genus
 *		 'ratio' => 1,							   ratio of the genus (0...1)
 *		 'taxon' => '',							  full taxon of the genus (incl. family) or of the family, ...
 *		 'ID' => '',								 ID of the genus, family, ....
 *		 'species' => array (						which species have we found
 *		   0 => array (							  first found species
 *			 'name' => '',						   name of the species
 *			 'commonName' => '',					 common name of species (only present if getMatchesCommonNames was called)
 *			 'distance' => 0,						distance of the species
 *			 'ratio' => 1,						   ratio of the species (0...1)
 *			 'taxon' => '',						  full taxon of the species
 *			 'taxonID' => '',						ID of the species
 *			 'syn' => '',							taxon of the synonym (if any)
 *			 'synID' => 0,						   ID of the synonym (if any)
 *			 'synonyms' => array (				   all synonyms for the species (only filled if getMatchesWithSynonyms() is called!)
 *			   0 => array (
 *				 'equalsSign' => '=',				either '='	 or '$equiv;'
 *				 'name' => '',					   name of synonym
 *				 'status' => '',					 status (e.g. 'syn.' or 'nom. inval.')
 *				 'taxonID' => '',					taxonID of current synonym
 *				 'basID' => '',					  basID of current synonym
 *				 'synID' => '',					  synID of current synonym
 *				 'synonyms' => array (			   all synonyms of the current synonym (if any)
 *				   0 => array (
 *					 . . .						   same structure as 'synonyms' one level above
 *				   ),
 *			 ),
 *		   ),
 *		   1 => array (							  second species
 *		   .
 *		   .
 *		   .
 *		   ),
 *	   ),
 *	   1 => array (								  second genus
 *	   .
 *	   .
 *	   .
 *	   ),
 *	 ),
 *   ),
 *   1 => array (									  second search
 *   .
 *   .
 *   .
 *   ),
 * ),
 * )
 */
require_once __DIR__ . '/inc/jsonRPCServer.php';
require_once __DIR__ . '/inc/variables.php';

/**
 * included via inc/variables.php
 *
 * @var array $options db host, user, password and name and serviceTaxamatch
 */

/**
 * anonymous function for automatic class loading
 *
 * @param string $class_name name of class and of file
 */
spl_autoload_register(function ($class_name)
{
	if (preg_match('|^\w+$|', $class_name)) {
		$path = 'inc/' . basename($class_name) . '.php';
		if (file_exists($path)) {
			error_reporting(E_ALL);
			include($path);
		} else {
			die("The requested library $class_name could not be found.");
		}
	}
});



// log the request
$dbLink = mysqli_connect($options['log']['dbhost'], $options['log']['dbuser'], $options['log']['dbpass'], $options['log']['dbname']);
if ($dbLink) {
	$dbLink->query("SET character set utf8");
	$dbLink->query("INSERT INTO tblrpclog SET
                     http_header = '"    . $dbLink->real_escape_string(var_export(apache_request_headers(), true)) . "',
                     http_post_data = '" . $dbLink->real_escape_string(file_get_contents('php://input')) . "',
                     remote_host = '"    . $dbLink->real_escape_string($_SERVER['REMOTE_ADDR']) . "'");
	$dbLink->close();
}

/**
 * implementation of the json rpc functionality
 */
$service = new taxamatchMdldService();
$ret = jsonRPCServer::handle($service);
if (!$ret) {
	echo "no request\n"
	   . "REQUEST_METHOD should be 'POST' but was: '" . $_SERVER['REQUEST_METHOD'] . "'\n"
	   . "CONTENT_TYPE should be 'application/json' but was: '" . $_SERVER['CONTENT_TYPE'] . "'";
}
