package countryutils

import (
	"slices"
	"testing"
)

func TestTheConstantsNameEveryContinentAndRegionInTheList(t *testing.T) {
	var continents, regions []string
	for _, c := range AllContinents() {
		continents = append(continents, string(c))
	}
	for _, r := range AllRegions() {
		regions = append(regions, string(r))
	}
	all, _ := Regions("")
	if !slices.Equal(continents, Continents()) || !slices.Equal(regions, all) {
		t.Fatalf("the constants differ from the list: %v %v", continents, regions)
	}
	for _, c := range All() {
		if got := Region(c.Region).Continent(); string(got) != c.Continent {
			t.Errorf("%s: %s is in %q, want %q", c.ISO2, c.Region, got, c.Continent)
		}
	}
	for _, c := range AllContinents() {
		want, _ := Regions(c)
		var got []string
		for _, r := range c.Regions() {
			got = append(got, string(r))
		}
		if !slices.Equal(got, want) {
			t.Errorf("%s: regions %v, want %v", c, got, want)
		}
	}
}

func TestAConstantFindsTheSameCountriesAsItsName(t *testing.T) {
	for _, c := range AllContinents() {
		byName, _ := InContinent(Continent(string(c)))
		byConstant, err := c.Countries()
		if err != nil || !slices.Equal(byName, byConstant) {
			t.Errorf("%s: %v", c, err)
		}
	}
	for _, r := range AllRegions() {
		byName, _ := InRegion(Region(string(r)))
		byConstant, err := r.Countries()
		if err != nil || !slices.Equal(byName, byConstant) {
			t.Errorf("%s: %v", r, err)
		}
	}
	if EasternAfrica.Continent() != Africa {
		t.Fatal("Eastern Africa is in Africa")
	}
}
