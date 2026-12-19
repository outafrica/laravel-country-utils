package countryutils

// Continent is a continent, one of UN M49's regions. The functions that take a continent take one
// of these constants; a name in any case works too, as Continent(name).
type Continent string

// The continents.
const (
	Africa   Continent = "Africa"
	Americas Continent = "Americas"
	Asia     Continent = "Asia"
	Europe   Continent = "Europe"
	Oceania  Continent = "Oceania"
)

// Region is a region, UN M49's most specific group. The functions that take a region take one of
// these constants; a name in any case works too, as Region(name).
type Region string

// The regions.
const (
	AustraliaAndNewZealand Region = "Australia and New Zealand"
	Caribbean              Region = "Caribbean"
	CentralAmerica         Region = "Central America"
	CentralAsia            Region = "Central Asia"
	EasternAfrica          Region = "Eastern Africa"
	EasternAsia            Region = "Eastern Asia"
	EasternEurope          Region = "Eastern Europe"
	Melanesia              Region = "Melanesia"
	Micronesia             Region = "Micronesia"
	MiddleAfrica           Region = "Middle Africa"
	NorthernAfrica         Region = "Northern Africa"
	NorthernAmerica        Region = "Northern America"
	NorthernEurope         Region = "Northern Europe"
	Polynesia              Region = "Polynesia"
	SouthAmerica           Region = "South America"
	SouthEasternAsia       Region = "South-eastern Asia"
	SouthernAfrica         Region = "Southern Africa"
	SouthernAsia           Region = "Southern Asia"
	SouthernEurope         Region = "Southern Europe"
	WesternAfrica          Region = "Western Africa"
	WesternAsia            Region = "Western Asia"
	WesternEurope          Region = "Western Europe"
)

var regionContinents = map[Region]Continent{
	AustraliaAndNewZealand: Oceania,
	Caribbean:              Americas,
	CentralAmerica:         Americas,
	CentralAsia:            Asia,
	EasternAfrica:          Africa,
	EasternAsia:            Asia,
	EasternEurope:          Europe,
	Melanesia:              Oceania,
	Micronesia:             Oceania,
	MiddleAfrica:           Africa,
	NorthernAfrica:         Africa,
	NorthernAmerica:        Americas,
	NorthernEurope:         Europe,
	Polynesia:              Oceania,
	SouthAmerica:           Americas,
	SouthEasternAsia:       Asia,
	SouthernAfrica:         Africa,
	SouthernAsia:           Asia,
	SouthernEurope:         Europe,
	WesternAfrica:          Africa,
	WesternAsia:            Asia,
	WesternEurope:          Europe,
}

// AllContinents returns every continent, alphabetically.
func AllContinents() []Continent {
	return []Continent{Africa, Americas, Asia, Europe, Oceania}
}

// AllRegions returns every region, alphabetically.
func AllRegions() []Region {
	return []Region{
		AustraliaAndNewZealand,
		Caribbean,
		CentralAmerica,
		CentralAsia,
		EasternAfrica,
		EasternAsia,
		EasternEurope,
		Melanesia,
		Micronesia,
		MiddleAfrica,
		NorthernAfrica,
		NorthernAmerica,
		NorthernEurope,
		Polynesia,
		SouthAmerica,
		SouthEasternAsia,
		SouthernAfrica,
		SouthernAsia,
		SouthernEurope,
		WesternAfrica,
		WesternAsia,
		WesternEurope,
	}
}

// Regions returns the continent's regions, alphabetically, or none for a continent that isn't one.
func (c Continent) Regions() []Region {
	var list []Region
	for _, r := range AllRegions() {
		if regionContinents[r] == c {
			list = append(list, r)
		}
	}
	return list
}

// Countries returns the continent's countries, in the order of the list.
func (c Continent) Countries() ([]Country, error) { return InContinent(c) }

// Continent returns the continent the region is in, or "" for a region that isn't one.
func (r Region) Continent() Continent { return regionContinents[r] }

// Countries returns the region's countries, in the order of the list.
func (r Region) Countries() ([]Country, error) { return InRegion(r) }
