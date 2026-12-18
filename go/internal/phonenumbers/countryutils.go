package phonenumbers

// laravel-country-utils' additions to its copy of nyaruka/phonenumbers.

// GetMetadataForRegion returns the region's metadata, or nil if the region is unknown.
func GetMetadataForRegion(regionCode string) *PhoneMetadata {
	return getMetadataForRegion(regionCode)
}
