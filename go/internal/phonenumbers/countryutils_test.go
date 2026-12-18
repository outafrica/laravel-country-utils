package phonenumbers

import (
	"bytes"
	"os"
	"testing"

	"google.golang.org/protobuf/proto"
)

// The embedded data must be built from data/phone/PhoneNumberMetadata.xml, the file PHP's data was
// written to. Compared before compression, so a Go version that compresses differently can't fail it.
func TestTheEmbeddedDataIsBuiltFromTheSharedFile(t *testing.T) {
	body, err := os.ReadFile("../../../data/phone/PhoneNumberMetadata.xml")
	if err != nil {
		t.Skip("only the repository has data/phone/")
	}
	collection, err := BuildPhoneMetadataCollection(body, false, false, false)
	if err != nil {
		t.Fatal(err)
	}
	want, err := proto.MarshalOptions{Deterministic: true}.Marshal(collection)
	if err != nil {
		t.Fatal(err)
	}
	got, err := decodeUnzip(numberData)
	if err != nil {
		t.Fatal(err)
	}
	if !bytes.Equal(got, want) {
		t.Fatal("run go run ./internal/phonenumbers/cmd/builddata ../data/phone in the go folder")
	}
}
