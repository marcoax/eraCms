export default class Geolocator {
  constructor() {
    this.gettingLocation = true
    this.location = null
    this.errorStr = ''
    this.isDiasbled = false
  }
  async getLocation() {
    return new Promise((resolve, reject) => {
      if (!('geolocation' in navigator)) {
        reject(new Error('Geolocation is not available.'))
      }
      navigator.geolocation.getCurrentPosition(
        pos => {
          resolve(pos)
        },
        err => {
          reject(err)
        }
      )
    })
  }

  async locateMe() {
    this.gettingLocation = true
    try {
      this.location = await this.getLocation()
      this.gettingLocation = false
    } catch (e) {
      this.gettingLocation = false
      this.errorStr = e.message
      this.isDiasbled = true;
    }
  }

  computeDistance(lat1, lon1, lat2, lon2, unit) {
    if (lat1 == lat2 && lon1 == lon2) {
      return 0
    }
    var radlat1 = (Math.PI * lat1) / 180
    var radlat2 = (Math.PI * lat2) / 180
    var theta = lon1 - lon2
    var radtheta = (Math.PI * theta) / 180
    var dist =
      Math.sin(radlat1) * Math.sin(radlat2) +
      Math.cos(radlat1) * Math.cos(radlat2) * Math.cos(radtheta)
    if (dist > 1) {
      dist = 1
    }
    dist = Math.acos(dist)
    dist = (dist * 180) / Math.PI
    dist = dist * 60 * 1.1515
    if (unit == "km") {
      dist = dist * 1.609344
    }
    if (unit == 'N') {
      dist = dist * 0.8684
    }
    return Number.parseFloat(dist).toFixed(2)
  }


  findPoints(points, targetDistance,unit='km') {
    return points
      .map(elem => {
        if (elem.latitude === undefined) return false
        const distance = this.computeDistance(
          this.location.coords.latitude,
          this.location.coords.longitude,
          elem.latitude,
          elem.longitude,
          unit
        )
        elem.distance = distance
        return elem
      })
      .filter(elem => elem.distance < targetDistance)
  }

  /* ATTUALMENTE NON USATE ******/
  pointPromise(points, targetDistance,unit='km') {
    return new Promise((resolve, reject) => {
      resolve(this.findPoints(points, targetDistance,unit)) // async operation successful
      reject('ko')
    })
  }
  haversine_distance(lat1, lon1, lat2, lon2, unit) {
    var R = 3958.8 // Radius of the Earth in miles
    var rlat1 = lat1 * (Math.PI / 180) // Convert degrees to radians
    var rlat2 = lat2 * (Math.PI / 180) // Convert degrees to radians
    var difflat = rlat2 - rlat1 // Radian difference (latitudes)
    var difflon = (lon2 - lon1) * (Math.PI / 180) // Radian difference (longitudes)

    var d =
        2 *
        R *
        Math.asin(
            Math.sqrt(
                Math.sin(difflat / 2) * Math.sin(difflat / 2) +
                Math.cos(rlat1) *
                Math.cos(rlat2) *
                Math.sin(difflon / 2) *
                Math.sin(difflon / 2)
            )
        )
    if (unit == 'km') {
      d = d * 1.609344
    }
    if (unit == 'N') {
      d = d * 0.8684
    }
    console.log({ haver: d })
    return d
  }
}
