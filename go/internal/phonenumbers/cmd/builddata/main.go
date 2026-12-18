// Command builddata builds the data this copy of nyaruka/phonenumbers embeds from
// data/phone/PhoneNumberMetadata.xml, which .github/phone-data.php writes from PHP's
// libphonenumber-for-php, so Go answers from the same release of Google's data as PHP and Rust.
//
// Run it from the go folder: go run ./internal/phonenumbers/cmd/builddata ../data/phone
//
// Adapted from nyaruka/phonenumbers' cmd/buildmetadata (MIT licence, see ../../LICENSE): it reads
// the shared file instead of cloning Google's repository, writes only the number and region data,
// and marshals deterministically, so the same input always gives the same bytes.
package main

import (
	"bytes"
	"compress/gzip"
	"encoding/binary"
	"fmt"
	"os"
	"path/filepath"
	"sort"
	"strings"

	"github.com/outafrica/laravel-country-utils/go/internal/phonenumbers"
	"google.golang.org/protobuf/proto"
)

const out = "internal/phonenumbers/data"

func main() {
	if len(os.Args) != 2 {
		fmt.Fprintln(os.Stderr, "usage: go run ./internal/phonenumbers/cmd/builddata ../data/phone")
		os.Exit(2)
	}
	if err := build(os.Args[1]); err != nil {
		fmt.Fprintln(os.Stderr, err)
		os.Exit(1)
	}
}

func build(dir string) error {
	body, err := os.ReadFile(filepath.Join(dir, "PhoneNumberMetadata.xml"))
	if err != nil {
		return err
	}
	collection, err := phonenumbers.BuildPhoneMetadataCollection(body, false, false, false)
	if err != nil {
		return fmt.Errorf("reading PhoneNumberMetadata.xml: %w", err)
	}
	data, err := proto.MarshalOptions{Deterministic: true}.Marshal(collection)
	if err != nil {
		return err
	}
	if err := write("metadata.xml.gz", data); err != nil {
		return err
	}
	regions, err := renderMap(phonenumbers.BuildCountryCodeToRegionMap(collection))
	if err != nil {
		return err
	}
	if err := write("countrycode_to_region.xml.gz", regions); err != nil {
		return err
	}
	fmt.Fprintf(os.Stderr, "%d territories\n", len(collection.GetMetadata()))
	return nil
}

// write gzips the data into the file, with no name or time in the header.
func write(name string, data []byte) error {
	var compressed bytes.Buffer
	w, err := gzip.NewWriterLevel(&compressed, gzip.BestCompression)
	if err != nil {
		return err
	}
	if _, err := w.Write(data); err != nil {
		return err
	}
	if err := w.Close(); err != nil {
		return err
	}
	return os.WriteFile(filepath.Join(out, name), compressed.Bytes(), 0o644)
}

// renderMap writes a map of calling code to regions as the package reads it: the regions as one
// string, then each code as a varint of the difference from the one before, the number of its
// regions and each region's index.
func renderMap(prefixMap map[int][]string) ([]byte, error) {
	keys := make([]int, 0, len(prefixMap))
	seen := make(map[string]bool)
	values := []string{}
	for k, vs := range prefixMap {
		keys = append(keys, k)
		for _, v := range vs {
			if !seen[v] {
				seen[v] = true
				values = append(values, v)
			}
		}
	}
	sort.Strings(values)
	sort.Ints(keys)
	index := make(map[string]int, len(values))
	for i, v := range values {
		index[v] = i
	}

	data := &bytes.Buffer{}
	joined := strings.Join(values, "\n")
	if err := binary.Write(data, binary.LittleEndian, uint32(len(joined))); err != nil {
		return nil, err
	}
	data.WriteString(joined)
	if err := binary.Write(data, binary.LittleEndian, uint32(len(keys))); err != nil {
		return nil, err
	}
	last := 0
	buf := make([]byte, binary.MaxVarintLen64)
	for _, key := range keys {
		data.Write(buf[:binary.PutUvarint(buf, uint64(key-last))])
		regions := prefixMap[key]
		data.WriteByte(uint8(len(regions)))
		for _, region := range regions {
			if err := binary.Write(data, binary.LittleEndian, uint16(index[region])); err != nil {
				return nil, err
			}
		}
		last = key
	}
	return data.Bytes(), nil
}
