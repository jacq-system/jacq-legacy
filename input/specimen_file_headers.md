# Specimen import and update file headers

Import and update files use the current names below. Previous names remain accepted as aliases; an old and a new name for the same field must not both occur in one file. Header matching ignores case and non-alphanumeric separators such as underscores. Unknown import headers and empty headers are rejected. Unknown update headers are listed in a warning and their columns are ignored.

| Current name | Previous name |
| --- | --- |
| herbNumber | HerbNummer |
| collectionID | collectionID |
| collectionNumber | CollectionNumber |
| identificationStatus | status |
| taxon | taxon |
| collectorTeam | Sammler |
| series | series |
| seriesNumber | series_number |
| collectorNumber | Nummer |
| alternateNumber | alt_number |
| dateBegin | Datum |
| dateEnd | Datum2 |
| identifier | det |
| typified | typified |
| typus | typus |
| identificationHistory | taxon_alt |
| countryName | nation_engl |
| province | provinz |
| collectingLocation | Fundort |
| collectingLocationEngl | Fundort_engl |
| habitat | Habitat |
| habitus | Habitus |
| notes | Bemerkungen |
| coordNS | coord_NS |
| latDegree | lat_degree |
| latMinute | lat_minute |
| latSecond | lat_second |
| coordWE | coord_WE |
| longDegree | long_degree |
| longMinute | long_minute |
| longSecond | long_second |
| quadrant | quadrant |
| quadrantSub | quadrant_sub |
| exactness | exactness |
| lowerAltitude | alt_min |
| higherAltitude | alt_max |
| digitalImage | digital_image |
| digitalImageObs | digital_image_obs |
| observation | observation |
| internalNotes | notes_internal |

Import files require the headers `herbNumber`, `collectionID`, `taxon` and `collectorTeam`; the `herbNumber` values may all be empty after confirmation, but cannot be empty in only some rows. Import files must not contain `checked` or `accessible`. Update files require `specimen_id`, and may additionally contain `checked` and `accessible`; other columns are optional. The specimen update CSV export and both text templates use the current names. The Excel import field list also uses the current names.

These are file-interface names. They map to existing internal fields and database columns, which are unchanged. External tools producing import or update files may continue to send old aliases, but should migrate to the current names.
